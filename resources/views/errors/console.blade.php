<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>{{ $serviceName }} — API Error Console</title>
    <style>
        /* Authentic Google Chrome Dark Mode Palette */
        :root {
            --chrome-bg: #202124;
            --chrome-surface: #292a2d;
            --chrome-surface-2: #303134;
            --chrome-hover: #35363a;
            --chrome-code-bg: #17181b;
            --chrome-border: #3c4043;
            --chrome-border-strong: #5f6368;
            --chrome-text: #e8eaed;
            --chrome-text-muted: #9aa0a6;
            --chrome-text-subtle: #80868b;
            --chrome-blue: #8ab4f8;
            --chrome-blue-bg: rgba(138, 180, 248, 0.14);
            --chrome-red: #f28b82;
            --chrome-red-bg: rgba(242, 139, 130, 0.14);
            --chrome-red-border: rgba(242, 139, 130, 0.34);
            --chrome-yellow: #fdd663;
            --chrome-yellow-bg: rgba(253, 214, 99, 0.14);
            --chrome-yellow-border: rgba(253, 214, 99, 0.34);
            --chrome-green: #81c995;
            --chrome-green-bg: rgba(129, 201, 149, 0.14);
            --chrome-green-border: rgba(129, 201, 149, 0.34);
            --chrome-purple: #c58af9;
            --chrome-orange: #fcad70;
            --font-sans: "Segoe UI", Roboto, -apple-system, BlinkMacSystemFont, "Helvetica Neue", Arial, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, "Cascadia Code", Consolas, "Liberation Mono", Menlo, monospace;
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            background: var(--chrome-bg);
            color: var(--chrome-text);
            font-family: var(--font-sans);
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        /* Top Chrome-style App Bar */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: var(--chrome-surface);
            border-bottom: 1px solid var(--chrome-border);
        }

        .topbar-inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 12px 16px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .brand-dot {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--chrome-surface-2);
            border: 1px solid var(--chrome-border);
            display: grid;
            place-items: center;
            color: var(--chrome-red);
            flex-shrink: 0;
        }

        .brand-title {
            font-size: 15px;
            font-weight: 600;
            color: var(--chrome-text);
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .brand-sub {
            font-size: 12px;
            color: var(--chrome-text-muted);
        }

        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 2px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.01em;
            border: 1px solid transparent;
        }

        .pill-ok {
            background: var(--chrome-green-bg);
            color: var(--chrome-green);
            border-color: var(--chrome-green-border);
        }

        .pill-err {
            background: var(--chrome-red-bg);
            color: var(--chrome-red);
            border-color: var(--chrome-red-border);
        }

        .pill-env {
            background: var(--chrome-blue-bg);
            color: var(--chrome-blue);
            border-color: rgba(138, 180, 248, 0.3);
            text-transform: uppercase;
        }

        .dot-live {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
        }

        .topbar-actions {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            height: 32px;
            padding: 0 12px;
            border-radius: 6px;
            border: 1px solid var(--chrome-border);
            background: var(--chrome-surface-2);
            color: var(--chrome-text);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: background 120ms ease, border-color 120ms ease;
        }

        .btn:hover {
            background: var(--chrome-hover);
            border-color: var(--chrome-border-strong);
        }

        .btn-danger {
            color: var(--chrome-red);
            border-color: var(--chrome-red-border);
            background: var(--chrome-red-bg);
        }

        .btn-danger:hover {
            background: rgba(242, 139, 130, 0.22);
        }

        .btn-primary {
            color: var(--chrome-blue);
            border-color: rgba(138, 180, 248, 0.35);
            background: var(--chrome-blue-bg);
        }

        .btn-primary:hover {
            background: rgba(138, 180, 248, 0.22);
        }

        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 16px;
        }

        /* DB / Critical Alert Banner */
        .alert-banner {
            background: var(--chrome-red-bg);
            border: 1px solid var(--chrome-red-border);
            border-radius: 10px;
            padding: 14px 16px;
            margin-bottom: 16px;
        }

        .alert-banner-title {
            font-weight: 600;
            color: var(--chrome-red);
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .alert-banner pre {
            margin: 8px 0 0;
            padding: 10px 12px;
            background: var(--chrome-code-bg);
            border: 1px solid var(--chrome-border);
            border-radius: 6px;
            color: var(--chrome-red);
            font-family: var(--font-mono);
            font-size: 12px;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
        }

        /* 4-Tile Stats Strip */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 16px;
        }

        .stat-card {
            background: var(--chrome-surface);
            border: 1px solid var(--chrome-border);
            border-radius: 10px;
            padding: 12px 14px;
        }

        .stat-label {
            font-size: 11.5px;
            color: var(--chrome-text-muted);
            font-weight: 500;
            margin-bottom: 4px;
        }

        .stat-value {
            font-size: 22px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }

        .stat-5xx { color: var(--chrome-red); }
        .stat-4xx { color: var(--chrome-yellow); }
        .stat-24h { color: var(--chrome-blue); }

        /* Filter & Search Bar */
        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 14px;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .chip {
            display: inline-flex;
            align-items: center;
            height: 30px;
            padding: 0 12px;
            border-radius: 999px;
            border: 1px solid var(--chrome-border);
            background: var(--chrome-surface);
            color: var(--chrome-text-muted);
            font-size: 12px;
            font-weight: 500;
            text-decoration: none;
            transition: all 120ms ease;
        }

        .chip:hover {
            background: var(--chrome-surface-2);
            color: var(--chrome-text);
        }

        .chip.active {
            background: var(--chrome-blue-bg);
            border-color: rgba(138, 180, 248, 0.45);
            color: var(--chrome-blue);
        }

        .search-form {
            display: flex;
            align-items: center;
            gap: 6px;
            flex: 1 1 260px;
            max-width: 380px;
        }

        .search-input {
            width: 100%;
            height: 32px;
            padding: 0 12px;
            border-radius: 6px;
            border: 1px solid var(--chrome-border);
            background: var(--chrome-surface-2);
            color: var(--chrome-text);
            font-family: inherit;
            font-size: 12.5px;
            outline: none;
        }

        .search-input::placeholder { color: var(--chrome-text-subtle); }
        .search-input:focus { border-color: var(--chrome-blue); }

        /* Error Accordion List */
        .error-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        details.error-item {
            background: var(--chrome-surface);
            border: 1px solid var(--chrome-border);
            border-radius: 10px;
            overflow: hidden;
            transition: border-color 120ms ease;
        }

        details.error-item[open] {
            border-color: var(--chrome-border-strong);
        }

        details.error-item.is-5xx {
            border-left: 3px solid var(--chrome-red);
        }

        details.error-item.is-4xx {
            border-left: 3px solid var(--chrome-yellow);
        }

        summary.error-summary {
            list-style: none;
            cursor: pointer;
            padding: 12px 14px;
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: start;
            gap: 12px;
            user-select: none;
        }

        summary.error-summary::-webkit-details-marker { display: none; }

        summary.error-summary:hover {
            background: var(--chrome-surface-2);
        }

        .badges {
            display: flex;
            align-items: center;
            gap: 6px;
            padding-top: 1px;
        }

        .status-badge {
            font-family: var(--font-mono);
            font-size: 12px;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 5px;
            border: 1px solid transparent;
        }

        .status-5xx {
            background: var(--chrome-red-bg);
            color: var(--chrome-red);
            border-color: var(--chrome-red-border);
        }

        .status-4xx {
            background: var(--chrome-yellow-bg);
            color: var(--chrome-yellow);
            border-color: var(--chrome-yellow-border);
        }

        .method-badge {
            font-family: var(--font-mono);
            font-size: 11px;
            font-weight: 600;
            padding: 2px 6px;
            border-radius: 5px;
            background: var(--chrome-blue-bg);
            color: var(--chrome-blue);
        }

        .summary-main {
            min-width: 0;
        }

        .error-path {
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 600;
            color: var(--chrome-text);
            word-break: break-all;
        }

        .error-msg {
            margin-top: 3px;
            font-size: 13px;
            color: var(--chrome-red);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            word-break: break-word;
        }

        details.is-4xx .error-msg {
            color: var(--chrome-yellow);
        }

        .error-meta-inline {
            margin-top: 4px;
            font-size: 11.5px;
            color: var(--chrome-text-muted);
            font-family: var(--font-mono);
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .summary-time {
            text-align: right;
            font-size: 11.5px;
            color: var(--chrome-text-muted);
            white-space: nowrap;
        }

        .summary-time strong {
            display: block;
            color: var(--chrome-text);
            font-weight: 500;
        }

        /* Expanded Inspector Body */
        .error-body {
            border-top: 1px solid var(--chrome-border);
            background: var(--chrome-code-bg);
            padding: 14px 16px;
        }

        .body-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }

        .kv-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 8px 16px;
            background: var(--chrome-surface);
            border: 1px solid var(--chrome-border);
            border-radius: 8px;
            padding: 10px 12px;
            margin-bottom: 12px;
            font-size: 12px;
        }

        .kv-label {
            color: var(--chrome-text-subtle);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .kv-val {
            font-family: var(--font-mono);
            color: var(--chrome-text);
            word-break: break-all;
            margin-top: 2px;
        }

        .kv-val.exc { color: var(--chrome-purple); }
        .kv-val.file { color: var(--chrome-orange); }

        .section-title {
            font-size: 11.5px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--chrome-text-muted);
            margin: 12px 0 6px;
        }

        .code-box {
            background: #141518;
            border: 1px solid var(--chrome-border);
            border-radius: 8px;
            padding: 10px 12px;
            font-family: var(--font-mono);
            font-size: 12px;
            line-height: 1.55;
            color: var(--chrome-text);
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
            margin: 0;
        }

        .trace-line {
            display: block;
            padding: 1px 0;
        }

        .trace-app { color: var(--chrome-blue); }
        .trace-vendor { color: var(--chrome-text-subtle); }

        .val-table {
            width: 100%;
            border-collapse: collapse;
            background: var(--chrome-surface);
            border: 1px solid var(--chrome-border);
            border-radius: 8px;
            overflow: hidden;
            font-size: 12.5px;
        }

        .val-table th, .val-table td {
            text-align: left;
            padding: 7px 10px;
            border-bottom: 1px solid var(--chrome-border);
            vertical-align: top;
        }

        .val-table tr:last-child td { border-bottom: none; }
        .val-table th {
            width: 180px;
            font-family: var(--font-mono);
            color: var(--chrome-yellow);
            font-weight: 600;
        }

        /* Empty State */
        .empty-state {
            background: var(--chrome-surface);
            border: 1px solid var(--chrome-border);
            border-radius: 12px;
            padding: 44px 20px;
            text-align: center;
        }

        .empty-icon {
            width: 48px;
            height: 48px;
            margin: 0 auto 12px;
            border-radius: 50%;
            background: var(--chrome-green-bg);
            border: 1px solid var(--chrome-green-border);
            color: var(--chrome-green);
            display: grid;
            place-items: center;
        }

        .empty-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--chrome-text);
            margin-bottom: 4px;
        }

        .empty-desc {
            font-size: 13px;
            color: var(--chrome-text-muted);
            max-width: 460px;
            margin: 0 auto;
        }

        /* Footer */
        .footer {
            margin-top: 20px;
            padding-top: 12px;
            border-top: 1px solid var(--chrome-border);
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 8px;
            font-size: 11.5px;
            color: var(--chrome-text-subtle);
            font-family: var(--font-mono);
        }

        @media (max-width: 720px) {
            .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            summary.error-summary { grid-template-columns: minmax(0, 1fr); gap: 6px; }
            .summary-time { text-align: left; }
            .val-table th { width: 110px; }
        }
    </style>
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <div class="brand">
            <div class="brand-dot" aria-hidden="true">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 9v4"></path>
                    <path d="M12 17h.01"></path>
                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                </svg>
            </div>
            <div>
                <div class="brand-title">
                    <span>{{ $serviceName }} — API Error Console</span>
                    <span class="pill pill-env">{{ $environment }}</span>
                    @if ($dbConnected)
                        <span class="pill pill-ok"><span class="dot-live"></span>DB OK · {{ $dbLatencyMs }}ms</span>
                    @else
                        <span class="pill pill-err"><span class="dot-live"></span>DB Error</span>
                    @endif
                </div>
                <div class="brand-sub">Live backend error diagnostics · Passwords &amp; tokens automatically redacted</div>
            </div>
        </div>

        <div class="topbar-actions">
            <a class="btn btn-primary" href="{{ route('root', array_filter(['filter' => $filter !== 'all' ? $filter : null, 'q' => $search !== '' ? $search : null])) }}">
                ↻ Refresh
            </a>
            <button type="button" class="btn" id="autoRefreshBtn" onclick="toggleAutoRefresh()">
                ⏱ Auto: OFF
            </button>
            @if ($stats['total'] > 0)
                <form method="POST" action="{{ route('errors.clear') }}" style="margin:0" onsubmit="return confirm('Clear all recorded API error logs?')">
                    @csrf
                    <button type="submit" class="btn btn-danger">✕ Clear All</button>
                </form>
            @endif
        </div>
    </div>
</header>

<main class="container">
    @if (! $dbConnected)
        <div class="alert-banner">
            <div class="alert-banner-title">Database Connection Failed</div>
            <div style="color:var(--chrome-text-muted);font-size:12.5px;">The API cannot reach PostgreSQL right now. Check Neon status and Vercel environment variables.</div>
            <pre>{{ $dbError }}</pre>
        </div>
    @elseif (! $tableReady)
        <div class="alert-banner">
            <div class="alert-banner-title">Error Log Table Missing</div>
            <div style="color:var(--chrome-text-muted);font-size:12.5px;">Run <code>php artisan migrate --force</code> to create the <code>api_error_logs</code> table.</div>
        </div>
    @endif

    <section class="stats-grid" aria-label="Error metrics">
        <div class="stat-card">
            <div class="stat-label">Total Logged</div>
            <div class="stat-value">{{ number_format($stats['total']) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">5xx Server Errors</div>
            <div class="stat-value stat-5xx">{{ number_format($stats['server_5xx']) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">4xx Client / Validation</div>
            <div class="stat-value stat-4xx">{{ number_format($stats['client_4xx']) }}</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Last 24 Hours</div>
            <div class="stat-value stat-24h">{{ number_format($stats['last_24h']) }}</div>
        </div>
    </section>

    <section class="toolbar">
        <nav class="filters" aria-label="Error filters">
            @php
                $chips = [
                    'all' => 'All',
                    '5xx' => '5xx Server',
                    '4xx' => '4xx Client',
                    '422' => '422 Validation',
                    'auth' => '401 / 403 Auth',
                ];
            @endphp
            @foreach ($chips as $key => $label)
                <a
                    href="{{ route('root', array_filter(['filter' => $key !== 'all' ? $key : null, 'q' => $search !== '' ? $search : null])) }}"
                    class="chip {{ $filter === $key ? 'active' : '' }}"
                >{{ $label }}</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('root') }}" class="search-form">
            @if ($filter !== 'all')
                <input type="hidden" name="filter" value="{{ $filter }}">
            @endif
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                class="search-input"
                placeholder="Search endpoint, message, file, status..."
                aria-label="Search errors"
            >
            <button type="submit" class="btn">Filter</button>
            @if ($search !== '')
                <a href="{{ route('root', array_filter(['filter' => $filter !== 'all' ? $filter : null])) }}" class="btn">Reset</a>
            @endif
        </form>
    </section>

    @if ($logs->isEmpty())
        <section class="empty-state">
            <div class="empty-icon" aria-hidden="true">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 6 9 17l-5-5"></path>
                </svg>
            </div>
            <div class="empty-title">
                @if ($search !== '' || $filter !== 'all')
                    No matching errors found
                @else
                    No API errors recorded
                @endif
            </div>
            <div class="empty-desc">
                @if ($search !== '' || $filter !== 'all')
                    Try switching the filter back to <strong>All</strong> or clearing your search query.
                @else
                    Everything is healthy. Any 4xx or 5xx API error from the Android app or server will automatically appear here with full stack trace and payload details.
                @endif
            </div>
        </section>
    @else
        <section class="error-list" aria-label="Recorded API errors">
            @foreach ($logs as $log)
                @php
                    $isServer = $log->status_code >= 500;
                    $dhakaTime = $log->created_at?->copy()->setTimezone($timezone);
                    $shortException = $log->exception_class ? class_basename($log->exception_class) : 'Exception';
                    $reportPayload = [
                        'id' => $log->id,
                        'status' => $log->status_code,
                        'method' => $log->method,
                        'path' => $log->path,
                        'url' => $log->url,
                        'time' => $dhakaTime?->format('Y-m-d h:i:s A').' BST',
                        'exception' => $log->exception_class,
                        'message' => $log->message,
                        'location' => $log->file ? ($log->file.($log->line ? ':'.$log->line : '')) : null,
                        'user' => $log->user_id ? ('#'.$log->user_id.' ('.($log->user_role ?? 'user').')') : 'guest',
                        'validation_errors' => $log->validation_errors,
                        'payload' => $log->request_payload,
                        'trace' => $log->trace,
                    ];
                @endphp
                <details class="error-item {{ $isServer ? 'is-5xx' : 'is-4xx' }}" {{ $loop->first && $isServer ? 'open' : '' }}>
                    <summary class="error-summary">
                        <div class="badges">
                            <span class="status-badge {{ $isServer ? 'status-5xx' : 'status-4xx' }}">{{ $log->status_code }}</span>
                            <span class="method-badge">{{ $log->method }}</span>
                        </div>

                        <div class="summary-main">
                            <div class="error-path">{{ $log->path }}</div>
                            <div class="error-msg">{{ $log->message }}</div>
                            <div class="error-meta-inline">
                                <span>{{ $shortException }}</span>
                                @if ($log->file)
                                    <span>{{ $log->file }}{{ $log->line ? ':'.$log->line : '' }}</span>
                                @endif
                                @if ($log->user_id)
                                    <span>user:#{{ $log->user_id }} ({{ $log->user_role ?? 'user' }})</span>
                                @endif
                            </div>
                        </div>

                        <div class="summary-time">
                            <strong>{{ $log->created_at?->diffForHumans() }}</strong>
                            <span>{{ $dhakaTime?->format('d M, h:i:s A') }}</span>
                        </div>
                    </summary>

                    <div class="error-body">
                        <div class="body-actions">
                            <button
                                type="button"
                                class="btn btn-primary"
                                data-report="{{ json_encode($reportPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"
                                onclick="copyErrorReport(this)"
                            >
                                ⧉ Copy Error Report
                            </button>
                            <form method="POST" action="{{ route('errors.destroy', $log->id) }}" style="margin:0">
                                @csrf
                                <button type="submit" class="btn">✓ Dismiss</button>
                            </form>
                        </div>

                        <div class="kv-grid">
                            <div>
                                <div class="kv-label">Exception</div>
                                <div class="kv-val exc">{{ $log->exception_class ?? '—' }}</div>
                            </div>
                            <div>
                                <div class="kv-label">Source Location</div>
                                <div class="kv-val file">{{ $log->file ? $log->file.($log->line ? ':'.$log->line : '') : '—' }}</div>
                            </div>
                            <div>
                                <div class="kv-label">Full URL</div>
                                <div class="kv-val">{{ $log->url ?? $log->path }}</div>
                            </div>
                            <div>
                                <div class="kv-label">Actor / Client</div>
                                <div class="kv-val">
                                    {{ $log->user_id ? 'User #'.$log->user_id.' ('.($log->user_role ?? 'user').')' : 'Guest / Unauthenticated' }}
                                    @if ($log->ip_address)
                                        · {{ $log->ip_address }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="section-title">Error Message</div>
                        <pre class="code-box" style="color: {{ $isServer ? 'var(--chrome-red)' : 'var(--chrome-yellow)' }}">{{ $log->message }}</pre>

                        @if (! empty($log->validation_errors))
                            <div class="section-title">Validation Errors</div>
                            <table class="val-table">
                                <tbody>
                                @foreach ($log->validation_errors as $field => $messages)
                                    <tr>
                                        <th>{{ $field }}</th>
                                        <td>{{ is_array($messages) ? implode(' · ', $messages) : (string) $messages }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        @endif

                        @if (! empty($log->request_payload))
                            <div class="section-title">Request Payload (Sanitized)</div>
                            <pre class="code-box">{{ json_encode($log->request_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
                        @endif

                        @if (! empty($log->trace))
                            <div class="section-title">Stack Trace</div>
                            <pre class="code-box">@foreach (explode("\n", $log->trace) as $frame)<span class="trace-line {{ str_contains($frame, 'vendor/') ? 'trace-vendor' : 'trace-app' }}">{{ $frame }}</span>@endforeach</pre>
                        @endif
                    </div>
                </details>
            @endforeach
        </section>
    @endif

    <footer class="footer">
        <span>PHP {{ $phpVersion }} · Laravel {{ $laravelVersion }} · {{ $timezone }}</span>
        <span>Retention: latest 250 errors · Health: /up</span>
    </footer>
</main>

<script>
    function copyErrorReport(btn) {
        try {
            const data = JSON.parse(btn.getAttribute('data-report') || '{}');
            const lines = [
                `[${data.status}] ${data.method} ${data.path} (${data.time})`,
                `Exception: ${data.exception || 'N/A'}`,
                `Message: ${data.message || 'N/A'}`,
                data.location ? `Location: ${data.location}` : null,
                `User: ${data.user}`,
                data.validation_errors ? `Validation:\n${JSON.stringify(data.validation_errors, null, 2)}` : null,
                data.payload ? `Payload:\n${JSON.stringify(data.payload, null, 2)}` : null,
                data.trace ? `Trace:\n${data.trace}` : null,
            ].filter(Boolean).join('\n\n');

            navigator.clipboard.writeText(lines).then(() => {
                const orig = btn.textContent;
                btn.textContent = '✓ Copied';
                setTimeout(() => { btn.textContent = orig; }, 1600);
            });
        } catch (e) {}
    }

    let autoTimer = null;
    function toggleAutoRefresh() {
        const btn = document.getElementById('autoRefreshBtn');
        if (autoTimer) {
            clearInterval(autoTimer);
            autoTimer = null;
            localStorage.removeItem('api_console_auto');
            btn.textContent = '⏱ Auto: OFF';
            btn.classList.remove('btn-primary');
        } else {
            localStorage.setItem('api_console_auto', '1');
            btn.textContent = '⏱ Auto: 30s';
            btn.classList.add('btn-primary');
            autoTimer = setInterval(() => window.location.reload(), 30000);
        }
    }

    if (localStorage.getItem('api_console_auto') === '1') {
        toggleAutoRefresh();
    }
</script>
</body>
</html>
