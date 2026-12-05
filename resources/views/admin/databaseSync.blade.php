<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Schema Sync — {{ config('app.name', 'Restaurant') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px 16px; background: #f7f8fa; color: #111827; font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .wrap { max-width: 760px; margin: 0 auto; }
        .card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 24px; margin-bottom: 18px; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04); }
        h1 { margin: 0 0 6px; font-size: 22px; color: #111827; }
        .sub { margin: 0; color: #475569; font-size: 14px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 12px; margin-top: 18px; }
        .stat { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 14px; }
        .stat-label { font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #64748b; font-weight: 700; }
        .stat-value { margin-top: 4px; font-size: 16px; font-weight: 700; color: #111827; word-break: break-word; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .ok { background: #dcfce7; color: #166534; }
        .warn { background: #fef3c7; color: #92400e; }
        .err { background: #fee2e2; color: #991b1b; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 18px; }
        button { cursor: pointer; border: none; border-radius: 10px; padding: 12px 20px; font-size: 14px; font-weight: 700; }
        .btn-primary { background: #c6a15b; color: #ffffff; }
        .btn-primary:hover { background: #b38e49; }
        .btn-secondary { background: #0f172a; color: #ffffff; }
        .btn-secondary:hover { background: #1e293b; }
        .alert { padding: 14px 16px; border-radius: 10px; font-size: 14px; margin-bottom: 18px; border: 1px solid transparent; }
        .alert-ok { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .alert-err { background: #fef2f2; border-color: #fecaca; color: #991b1b; }
        pre { background: #0f172a; color: #e2e8f0; padding: 14px; border-radius: 10px; font-size: 12px; overflow-x: auto; white-space: pre-wrap; margin: 12px 0 0; }
        ul { margin: 10px 0 0; padding-left: 18px; color: #475569; font-size: 13px; }
        li { margin-bottom: 4px; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>Database Schema Sync</h1>
        <p class="sub">Safely creates any missing tables, columns, roles, menus, and default theme settings without SSH/terminal access.</p>

        <div class="grid">
            <div class="stat">
                <div class="stat-label">Connection</div>
                <div class="stat-value">
                    @if($status['connected'])
                        <span class="badge ok">Connected</span>
                    @else
                        <span class="badge err">Disconnected</span>
                    @endif
                </div>
            </div>
            <div class="stat">
                <div class="stat-label">Database</div>
                <div class="stat-value">{{ $status['database'] ?: 'N/A' }}</div>
            </div>
            <div class="stat">
                <div class="stat-label">Pending Migrations</div>
                <div class="stat-value">
                    @if($status['pending_count'] === 0)
                        <span class="badge ok">0 Pending</span>
                    @else
                        <span class="badge warn">{{ $status['pending_count'] }} Pending</span>
                    @endif
                </div>
            </div>
            <div class="stat">
                <div class="stat-label">Existing Users</div>
                <div class="stat-value">{{ $status['users_count'] }}</div>
            </div>
        </div>

        @if(!empty($status['error']))
            <div class="alert alert-err" style="margin-top:16px; margin-bottom:0;">
                <strong>Database Error:</strong> {{ $status['error'] }}
            </div>
        @endif

        <div class="actions">
            <form method="POST" action="{{ route('admin.migrate-db.sync', ['token' => $token]) }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <button type="submit" class="btn-primary">Sync Missing Tables &amp; Columns</button>
            </form>

            @if($status['connected'] && $status['is_empty_db'])
                <form method="POST" action="{{ route('admin.migrate-db.seed', ['token' => $token]) }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <button type="submit" class="btn-secondary">Initialize Empty Database (Seed Defaults)</button>
                </form>
            @endif
        </div>
    </div>

    @if(!empty($result))
        <div class="alert {{ !empty($result['status']) ? 'alert-ok' : 'alert-err' }}">
            <strong>{{ !empty($result['status']) ? 'Success:' : 'Error:' }}</strong> {{ $result['message'] ?? '' }}
            @if(!empty($result['reconciled']))
                <div style="margin-top:8px; font-size:13px;">
                    Reconciled {{ count($result['reconciled']) }} pre-existing table migration(s).
                </div>
            @endif
            @if(!empty($result['migrate_output']))
                <pre>{{ $result['migrate_output'] }}</pre>
            @endif
            @if(!empty($result['seed_output']))
                <pre>{{ $result['seed_output'] }}</pre>
            @endif
        </div>
    @endif

    @if($status['pending_count'] > 0)
        <div class="card">
            <h2 style="margin:0; font-size:16px;">Pending Migrations ({{ $status['pending_count'] }})</h2>
            <ul>
                @foreach($status['pending'] as $migration)
                    <li>{{ $migration }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(!empty($status['last_sync']))
        <div class="card">
            <h2 style="margin:0 0 8px; font-size:16px;">Last Sync Record</h2>
            <p class="sub">Synced at: <strong>{{ $status['last_sync']['synced_at'] ?? 'Unknown' }}</strong></p>
        </div>
    @endif
</div>
</body>
</html>
