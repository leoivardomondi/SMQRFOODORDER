<?php

namespace App\Http\Middleware;

use App\Services\DatabaseSchemaSyncService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class EnsureDatabaseSchemaSynced
{
    public function __construct(private DatabaseSchemaSyncService $syncService)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        if (
            !filter_var(env('AUTO_SYNC_SCHEMA', true), FILTER_VALIDATE_BOOLEAN)
            || $request->is('install', 'install/*', 'admin/migrate-db', 'admin/migrate-db/*')
        ) {
            return $next($request);
        }

        if ($this->syncService->isUpToDate()) {
            return $next($request);
        }

        if (File::exists(storage_path('installed')) || $this->syncService->hasExistingDatabaseData()) {
            $result = $this->syncService->ensureSynced(false, false);
            if (!empty($result['status']) && !File::exists(storage_path('installed'))) {
                @File::put(storage_path('installed'), 'Auto-synced existing database on ' . now()->toDateTimeString() . PHP_EOL);
            }
        }

        return $next($request);
    }
}
