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
    <main>
        @if (session('success'))
            <div class="flash">{{ session('success') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
