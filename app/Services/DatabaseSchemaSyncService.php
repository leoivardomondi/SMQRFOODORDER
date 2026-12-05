<?php

namespace App\Services;

use App\Libraries\AppLibrary;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Smartisan\Settings\Facades\Settings;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

class DatabaseSchemaSyncService
{
    private const LOCK_FILE = 'framework/schema_sync.lock';

    /**
     * Fast path check: returns true if the current DB + migration set
     * has already been synced.
     */
    public function isUpToDate(): bool
    {
        return File::exists($this->markerPath());
    }

    /**
     * Detect an existing restaurant database that already contains users/settings,
     * so cPanel deployments pointing at an existing DB auto-sync instead of
     * falling into the destructive `/install` (`migrate:fresh`) wizard.
     */
    public function hasExistingDatabaseData(): bool
    {
        try {
            DB::connection()->getPdo();
            return Schema::hasTable('users') && DB::table('users')->exists();
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * Automatically ensure all tables, columns, and default settings exist.
     * Safe to invoke from HTTP middleware: short-circuits on marker file (<0.1ms)
     * and serializes concurrent requests via an exclusive file lock.
     */
    public function ensureSynced(bool $force = false, bool $seedIfEmpty = false): array
    {
        $markerPath = $this->markerPath();

        if (!$force && !$seedIfEmpty && File::exists($markerPath)) {
            return [
                'status'  => true,
                'skipped' => true,
                'message' => 'Database schema is already up to date.',
            ];
        }

        $lockPath = storage_path(self::LOCK_FILE);
        File::ensureDirectoryExists(dirname($lockPath));

        $lockHandle = @fopen($lockPath, 'c+');
        if ($lockHandle === false) {
            return $this->runSync($markerPath, $force, $seedIfEmpty);
        }

        try {
            if (!flock($lockHandle, LOCK_EX)) {
                return [
                    'status'  => false,
                    'skipped' => true,
                    'message' => 'Could not acquire schema sync lock.',
                ];
            }

            if (!$force && !$seedIfEmpty && File::exists($markerPath)) {
                return [
                    'status'  => true,
                    'skipped' => true,
                    'message' => 'Database schema is already up to date.',
                ];
            }

            return $this->runSync($markerPath, $force, $seedIfEmpty);
        } finally {
            flock($lockHandle, LOCK_UN);
            fclose($lockHandle);
        }
    }

    /**
     * Inspect current database and migration state for the browser UI.
     */
    public function status(): array
    {
        $connection = config('database.default');
        $database   = config("database.connections.{$connection}.database");
        $files      = $this->migrationFiles();

        $result = [
            'connected'        => false,
            'connection'       => $connection,
            'database'         => $database,
            'total_migrations' => count($files),
            'pending_count'    => 0,
            'pending'          => [],
            'is_empty_db'      => false,
            'users_count'      => 0,
            'installed_file'   => File::exists(storage_path('installed')),
            'marker_exists'    => $this->isUpToDate(),
            'last_sync'        => null,
            'error'            => null,
        ];

        if ($result['marker_exists']) {
            $decoded = json_decode((string) @File::get($this->markerPath()), true);
            if (is_array($decoded)) {
                $result['last_sync'] = $decoded;
            }
        }

        try {
            DB::connection()->getPdo();
            $result['connected'] = true;

            $ran = Schema::hasTable('migrations')
                ? DB::table('migrations')->pluck('migration')->all()
                : [];

            $pending = [];
            foreach (array_keys($files) as $name) {
                if (!in_array($name, $ran, true)) {
                    $pending[] = $name;
                }
            }

            $result['pending']       = $pending;
            $result['pending_count'] = count($pending);

            if (Schema::hasTable('users')) {
                $result['users_count'] = (int) DB::table('users')->count();
                $result['is_empty_db'] = $result['users_count'] === 0;
            } else {
                $result['is_empty_db'] = true;
            }
        } catch (Throwable $e) {
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    /**
     * Remove cached sync markers so the next request or sync re-verifies schema.
     */
    public function clearMarkers(): void
    {
        $pattern = storage_path('framework/schema_sync_*.json');
        foreach (glob($pattern) ?: [] as $file) {
            @unlink($file);
        }
    }

    private function runSync(string $markerPath, bool $force, bool $seedIfEmpty): array
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            return [
                'status'  => false,
                'skipped' => false,
                'message' => 'Database connection failed: ' . $e->getMessage(),
            ];
        }

        try {
            if (!Schema::hasTable('migrations')) {
                Artisan::call('migrate:install');
            }

            $reconciled = $this->reconcileExistingTables();

            Artisan::call('migrate', ['--force' => true]);
            $migrateOutput = trim((string) Artisan::output());

            $seeded = false;
            $seedOutput = '';
            $isEmptyUsers = Schema::hasTable('users') && DB::table('users')->count() === 0;
            $isEmptySettings = Schema::hasTable('settings') && DB::table('settings')->count() === 0;
            $shouldAutoSeed = $seedIfEmpty
                || (File::exists(storage_path('installed')) && $isEmptyUsers && $isEmptySettings);

            if ($shouldAutoSeed && $isEmptyUsers) {
                Artisan::call('db:seed', ['--force' => true]);
                $seedOutput = trim((string) Artisan::output());
                $seeded = true;
            }

            if (!File::exists(storage_path('installed')) && Schema::hasTable('users') && DB::table('users')->exists()) {
                @File::put(storage_path('installed'), 'Synced database on ' . now()->toDateTimeString() . PHP_EOL);
            }

            $fcmRestored = $this->restoreFirebaseServiceWorkerIfConfigured();

            try {
                app(PermissionRegistrar::class)->forgetCachedPermissions();
            } catch (Throwable $e) {
                // Ignore if permission cache is not initialized yet.
            }

            Artisan::call('cache:clear');
            Artisan::call('view:clear');

            $this->clearMarkers();
            $finalMarkerPath = $this->markerPath();
            $summary = [
                'synced_at'       => now()->toIso8601String(),
                'database'        => config('database.connections.' . config('database.default') . '.database'),
                'reconciled'      => $reconciled,
                'seeded'          => $seeded,
                'fcm_restored'    => $fcmRestored,
                'migrate_output'  => $migrateOutput,
                'seed_output'     => $seedOutput,
            ];
            File::put($finalMarkerPath, json_encode($summary, JSON_PRETTY_PRINT));

            return [
                'status'         => true,
                'skipped'        => false,
                'reconciled'     => $reconciled,
                'seeded'         => $seeded,
                'fcm_restored'   => $fcmRestored,
                'migrate_output' => $migrateOutput,
                'seed_output'    => $seedOutput,
                'message'        => 'Database schema synchronized successfully.',
            ];
        } catch (Throwable $e) {
            Log::error('DatabaseSchemaSyncService error: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return [
                'status'  => false,
                'skipped' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * For existing databases imported via SQL dump whose `migrations` table is
     * missing rows for already-created base tables, record those create-table
     * migrations so `migrate` creates only missing tables and columns.
     */
    private function reconcileExistingTables(): array
    {
        $ran = DB::table('migrations')->pluck('migration')->all();
        $reconciled = [];
        $files = $this->migrationFiles();

        foreach ($files as $name => $path) {
            if (in_array($name, $ran, true)) {
                continue;
            }

            $contents = (string) @File::get($path);

            // Only reconcile pure table-creation migrations (never alter/data migrations).
            if (preg_match('/Schema::table\s*\(/', $contents)) {
                continue;
            }

            $tables = $this->extractCreatedTables($name, $contents);
            if (empty($tables)) {
                continue;
            }

            $allExist = true;
            foreach ($tables as $table) {
                if (!Schema::hasTable($table)) {
                    $allExist = false;
                    break;
                }
            }

            if ($allExist) {
                DB::table('migrations')->insert([
                    'migration' => $name,
                    'batch'     => 1,
                ]);
                $reconciled[] = $name;
            }
        }

        return $reconciled;
    }

    private function extractCreatedTables(string $migrationName, string $contents): array
    {
        if (str_contains($migrationName, 'create_permission_tables')) {
            return ['permissions', 'roles', 'model_has_permissions', 'model_has_roles', 'role_has_permissions'];
        }

        if (str_contains($migrationName, 'create_settings_table')) {
            return [(string) config('settings.repositories.database.table', 'settings')];
        }

        $tables = [];
        if (preg_match_all("/Schema::create\s*\(\s*['\"]([a-zA-Z0-9_]+)['\"]/", $contents, $matches)) {
            $tables = array_values(array_unique($matches[1]));
        }

        return $tables;
    }

    private function migrationFiles(): array
    {
        $paths = glob(database_path('migrations/*.php')) ?: [];
        sort($paths);

        $files = [];
        foreach ($paths as $path) {
            $files[pathinfo($path, PATHINFO_FILENAME)] = $path;
        }

        return $files;
    }

    private function markerPath(): string
    {
        $connection = (string) config('database.default', 'mysql');
        $host       = (string) config("database.connections.{$connection}.host", '');
        $database   = (string) config("database.connections.{$connection}.database", '');
        $fileNames  = array_keys($this->migrationFiles());

        $fingerprint = md5(json_encode([
            'connection'   => $connection,
            'host'         => $host,
            'database'     => $database,
            'migrations'   => $fileNames,
            'sw_populated' => $this->isFirebaseServiceWorkerPopulated(),
        ]));

        return storage_path("framework/schema_sync_{$fingerprint}.json");
    }

    /**
     * Automatically restore public/firebase-messaging-sw.js from the database's
     * saved notification settings if a git pull replaced it with empty placeholders.
     */
    private function restoreFirebaseServiceWorkerIfConfigured(): bool
    {
        if ($this->isFirebaseServiceWorkerPopulated()) {
            return false;
        }

        try {
            if (!Schema::hasTable((string) config('settings.repositories.database.table', 'settings'))) {
                return false;
            }

            $notification = Settings::group('notification')->all();
            if (blank($notification['notification_fcm_api_key'] ?? null)) {
                return false;
            }

            $payload = (object) [
                'notification_fcm_api_key'             => $notification['notification_fcm_api_key'] ?? '',
                'notification_fcm_auth_domain'         => $notification['notification_fcm_auth_domain'] ?? '',
                'notification_fcm_project_id'          => $notification['notification_fcm_project_id'] ?? '',
                'notification_fcm_storage_bucket'      => $notification['notification_fcm_storage_bucket'] ?? '',
                'notification_fcm_messaging_sender_id' => $notification['notification_fcm_messaging_sender_id'] ?? '',
                'notification_fcm_app_id'              => $notification['notification_fcm_app_id'] ?? '',
                'notification_fcm_measurement_id'      => $notification['notification_fcm_measurement_id'] ?? '',
            ];

            AppLibrary::fcmDataBind($payload);
            return true;
        } catch (Throwable $e) {
            Log::warning('Could not auto-restore firebase-messaging-sw.js: ' . $e->getMessage());
            return false;
        }
    }

    private function isFirebaseServiceWorkerPopulated(): bool
    {
        $swPath = public_path('firebase-messaging-sw.js');
        if (!File::exists($swPath)) {
            return false;
        }

        $content = (string) @File::get($swPath);
        return (bool) preg_match('/apiKey:\s*"[^"]+"/', $content);
    }
}
