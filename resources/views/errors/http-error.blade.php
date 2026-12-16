<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title>{{ $statusCode }} — {{ $title }}</title>
    <style>
        :root {
            --chrome-bg: #202124;
            --chrome-surface: #292a2d;
            --chrome-surface-2: #303134;
            --chrome-code-bg: #17181b;
            --chrome-border: #3c4043;
            --chrome-text: #e8eaed;
            --chrome-muted: #9aa0a6;
            --chrome-blue: #8ab4f8;
            --chrome-red: #f28b82;
            --chrome-red-bg: rgba(242, 139, 130, 0.14);
            --chrome-yellow: #fdd663;
            --chrome-yellow-bg: rgba(253, 214, 99, 0.14);
            --chrome-purple: #c58af9;
            --font-sans: "Segoe UI", Roboto, -apple-system, BlinkMacSystemFont, Arial, sans-serif;
            --font-mono: ui-monospace, SFMono-Regular, Consolas, Menlo, monospace;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--chrome-bg);
            color: var(--chrome-text);
            font-family: var(--font-sans);
            display: grid;
            place-items: center;
            padding: 20px;
        }
        .card {
            width: 100%;
            max-width: 720px;
            background: var(--chrome-surface);
            border: 1px solid var(--chrome-border);
            border-radius: 12px;
            padding: 24px;
        }
        .badge {
            display: inline-block;
            font-family: var(--font-mono);
            font-size: 13px;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
            margin-bottom: 12px;
            color: {{ $statusCode >= 500 ? 'var(--chrome-red)' : 'var(--chrome-yellow)' }};
            background: {{ $statusCode >= 500 ? 'var(--chrome-red-bg)' : 'var(--chrome-yellow-bg)' }};
        }
        h1 { margin: 0 0 8px; font-size: 20px; font-weight: 600; }
        p { margin: 0 0 16px; color: var(--chrome-muted); font-size: 13.5px; }
        .meta {
            background: var(--chrome-code-bg);
            border: 1px solid var(--chrome-border);
            border-radius: 8px;
            padding: 12px 14px;
            font-family: var(--font-mono);
            font-size: 12px;
            line-height: 1.6;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-word;
            margin-bottom: 16px;
        }
        .exc { color: var(--chrome-purple); }
        .msg { color: {{ $statusCode >= 500 ? 'var(--chrome-red)' : 'var(--chrome-yellow)' }}; }
        .btn {
            display: inline-flex;
            align-items: center;
            height: 34px;
            padding: 0 14px;
            border-radius: 6px;
            border: 1px solid rgba(138, 180, 248, 0.35);
            background: rgba(138, 180, 248, 0.14);
            color: var(--chrome-blue);
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
        }
        .btn:hover { background: rgba(138, 180, 248, 0.22); }
    </style>
</head>
<body>
<div class="card">
    <div class="badge">HTTP {{ $statusCode }} · {{ $method }}</div>
    <h1>{{ $title }}</h1>
    <p>This error has been recorded in the API Error Console for inspection.</p>
    <div class="meta"><span class="exc">{{ $exceptionClass }}</span>
Path: {{ $path }}
<span class="msg">{{ $message }}</span>@if (! empty($location))

Location: {{ $location }}@endif</div>
    <a class="btn" href="{{ url('/') }}">← Open API Error Console</a>
</div>
</body>
</html>
