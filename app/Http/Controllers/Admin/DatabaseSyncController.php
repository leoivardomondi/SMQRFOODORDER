<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DatabaseSchemaSyncService;
use Illuminate\Http\Request;

class DatabaseSyncController extends Controller
{
    public function __construct(private DatabaseSchemaSyncService $syncService)
    {
    }

    public function index(Request $request)
    {
        $token = $this->authorizeToken($request);
        $status = $this->syncService->status();

        if ($request->wantsJson() || $request->query('format') === 'json') {
            return response()->json([
                'status' => true,
                'data'   => $status,
            ]);
        }

        return view('admin.databaseSync', [
            'status' => $status,
            'token'  => $token,
            'result' => session('sync_result'),
        ]);
    }

    public function sync(Request $request)
    {
        $token = $this->authorizeToken($request);
        $result = $this->syncService->ensureSynced(true, false);

        if ($request->wantsJson() || $request->query('format') === 'json') {
            return response()->json($result, $result['status'] ? 200 : 500);
        }

        return redirect()
            ->route('admin.migrate-db', ['token' => $token])
            ->with('sync_result', $result);
    }

    public function seed(Request $request)
    {
        $token = $this->authorizeToken($request);
        $status = $this->syncService->status();

        if (!$status['is_empty_db']) {
            $result = [
                'status'  => false,
                'message' => 'Seeding skipped: this database already contains users. Existing restaurant data is protected.',
            ];
        } else {
            $result = $this->syncService->ensureSynced(true, true);
        }

        if ($request->wantsJson() || $request->query('format') === 'json') {
            return response()->json($result, $result['status'] ? 200 : 422);
        }

        return redirect()
            ->route('admin.migrate-db', ['token' => $token])
            ->with('sync_result', $result);
    }

    private function authorizeToken(Request $request): string
    {
        $expectedSecret = (string) env('MIGRATE_SECRET', '');
        $providedSecret = (string) ($request->query('token') ?? $request->input('token', ''));

        abort_if(
            blank($expectedSecret) || !hash_equals($expectedSecret, $providedSecret),
            403,
            'Unauthorized. Set MIGRATE_SECRET in .env and pass ?token=YOUR_SECRET.'
        );

        return $providedSecret;
    }
}
