<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('lti.tool_name'))</title>
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #f4f6f8;
            color: #16191f;
        }
        header {
            background: #16191f;
            color: #fff;
            padding: 16px 32px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        header .brand { font-weight: 700; font-size: 18px; }
        header .brand span { color: #ff9900; }
        header .session {
            font-size: 13px;
            color: #c7cbd1;
        }
        main {
            max-width: 960px;
            margin: 0 auto;
            padding: 32px;
        }
        .card {
            background: #fff;
            border: 1px solid #e2e5e9;
            border-radius: 10px;
            padding: 24px;
            margin-bottom: 16px;
        }
        .badge {
            display: inline-block;
            font-size: 12px;
            font-weight: 600;
            padding: 3px 10px;
            border-radius: 999px;
            background: #eef1f4;
            color: #4a5057;
        }
        .badge.launched { background: #e6f4ea; color: #1e7e34; }
        .badge.locked { background: #fdecea; color: #b3261e; }
        a.button, button.button {
            display: inline-block;
            background: #ff9900;
            color: #16191f;
            font-weight: 700;
            border: none;
            border-radius: 6px;
            padding: 10px 18px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }
        a.button.secondary, button.button.secondary {
            background: transparent;
            border: 1px solid #16191f;
            color: #16191f;
        }
        .course-list { display: grid; gap: 16px; }
        .course-list a { text-decoration: none; color: inherit; }
        .flash {
            background: #e6f4ea;
            color: #1e7e34;
            border: 1px solid #b7e1c1;
            border-radius: 8px;
            padding: 12px 16px;
            margin-bottom: 16px;
        }
        .flash.error {
            background: #fdecea;
            color: #b3261e;
            border-color: #f6c5c0;
        }
        .section-grid { display: grid; gap: 16px; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
        .section-grid a { text-decoration: none; color: inherit; }
        dl.kv { margin: 0; }
        dl.kv div { display: flex; gap: 8px; padding: 6px 0; border-bottom: 1px solid #eef1f4; flex-wrap: wrap; }
        dl.kv div:last-child { border-bottom: none; }
        dl.kv dt { flex: 0 0 220px; color: #4a5057; font-size: 13px; font-weight: 600; }
        dl.kv dd { margin: 0; flex: 1; font-size: 13px; word-break: break-all; }
        code, dl.kv dd code { background: #f4f6f8; border-radius: 4px; padding: 2px 6px; font-size: 12px; }
        table.data { width: 100%; border-collapse: collapse; font-size: 13px; }
        table.data th, table.data td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #eef1f4; }
        table.data th { color: #4a5057; font-size: 12px; text-transform: uppercase; letter-spacing: 0.03em; }
        pre.dump {
            background: #16191f;
            color: #d6e0ea;
            padding: 16px;
            border-radius: 8px;
            overflow-x: auto;
            font-size: 12px;
            line-height: 1.5;
        }
        form.inline-form { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-top: 12px; }
        form.inline-form input[type=number], form.inline-form input[type=text] {
            border: 1px solid #c7cbd1; border-radius: 6px; padding: 8px 10px; font-size: 14px;
        }
        textarea.settings-input {
            width: 100%; min-height: 110px; font-family: monospace; font-size: 13px;
            border: 1px solid #c7cbd1; border-radius: 6px; padding: 10px;
        }
        .muted { color: #8a8f96; font-size: 13px; }
        .warning {
            background: #fff8e6; color: #8a6100; border: 1px solid #f0dca3;
            border-radius: 8px; padding: 10px 14px; font-size: 13px; margin: 8px 0;
        }
        .top-nav {
            background: #232f3e;
            padding: 10px 32px;
            display: flex;
            gap: 24px;
        }
        .top-nav a {
            color: #d6e0ea;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }
        .top-nav a:hover, .top-nav a.active {
            color: #ff9900;
        }
    </style>
</head>
<body>
    <header>
        <div class="brand">AWS <span>Skill Builder</span> — Playground Tool</div>
        <div class="session">
            @auth
                Signed in as <strong>{{ auth()->user()->name }}</strong>
                <form method="POST" action="{{ route('logout') }}" style="display:inline; margin-left:12px;">
                    @csrf
                    <button type="submit" class="button secondary" style="padding:4px 10px; font-size:12px; color:#fff; border-color:#c7cbd1;">Logout</button>
                </form>
            @else
                Not signed in
            @endauth
        </div>
    </header>
    <nav class="top-nav">
        <a href="{{ route('lti.services.index') }}" class="{{ request()->is('lti/services*') ? 'active' : '' }}">🛠️ LTI Services & Setup</a>
        <a href="{{ route('courses.index') }}" class="{{ request()->is('courses*') ? 'active' : '' }}">📚 Course Catalog</a>
    </nav>
    <main>
        @if (session('success'))
            <div class="flash">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="flash error">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
