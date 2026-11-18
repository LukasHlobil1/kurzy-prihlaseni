<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Kurzy') · Kurzy a přihlášky</title>
    <style>
        :root {
            --bg: #f6f5f1; --surface: #ffffff; --ink: #1d2433; --muted: #667085;
            --line: #e4e2db; --accent: #2f5d50; --accent-ink: #ffffff; --accent-soft: #e3eee9;
            --danger: #b4372f; --danger-soft: #fbe9e7; --warn: #a96a12; --warn-soft: #fbf0dc;
            --radius: 10px;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink);
               font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        a { color: var(--accent); }
        header.top { background: var(--ink); color: #fff; }
        header.top .wrap { display: flex; align-items: center; gap: 28px; padding-top: 14px; padding-bottom: 14px; }
        header.top .brand { font-weight: 700; letter-spacing: .02em; color: #fff; text-decoration: none; }
        header.top nav a { color: #c9cfdb; text-decoration: none; margin-right: 18px; }
        header.top nav a.active, header.top nav a:hover { color: #fff; }
        .wrap { max-width: 1080px; margin: 0 auto; padding: 0 20px; }
        main.wrap { padding-top: 28px; padding-bottom: 60px; }
        h1 { font-size: 26px; margin: 0; }
        h2 { font-size: 18px; margin: 0 0 14px; }
        .page-head { display: flex; justify-content: space-between; align-items: center; gap: 16px; margin-bottom: 20px; flex-wrap: wrap; }
        .muted { color: var(--muted); }
        .card { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 20px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--line); vertical-align: middle; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); font-weight: 600; }
        tr:last-child td { border-bottom: 0; }
        .btn { display: inline-block; border: 1px solid var(--line); background: var(--surface); color: var(--ink);
               padding: 7px 14px; border-radius: 8px; font: inherit; cursor: pointer; text-decoration: none; }
        .btn:hover { border-color: #c8c5bb; }
        .btn-primary { background: var(--accent); border-color: var(--accent); color: var(--accent-ink); }
        .btn-primary:hover { filter: brightness(1.08); border-color: var(--accent); }
        .btn-danger { color: var(--danger); }
        .btn-sm { padding: 4px 10px; font-size: 13px; }
        .actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        form.inline { display: inline; }
        label { display: block; font-weight: 600; margin-bottom: 4px; font-size: 14px; }
        input[type=text], input[type=email], input[type=number], input[type=date], input[type=datetime-local], select {
            width: 100%; padding: 8px 10px; border: 1px solid #cfccc3; border-radius: 8px; font: inherit; background: #fff; }
        .field { margin-bottom: 16px; }
        .field .error { color: var(--danger); font-size: 13px; margin-top: 4px; }
        .is-invalid { border-color: var(--danger) !important; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0 20px; }
        .filters { display: flex; gap: 14px; align-items: flex-end; flex-wrap: wrap; }
        .filters .field { margin: 0; min-width: 150px; }
        .check { display: flex; gap: 8px; align-items: center; font-weight: 500; padding-bottom: 8px; }
        .flash { padding: 12px 16px; border-radius: 8px; margin-bottom: 18px; }
        .flash-success { background: var(--accent-soft); color: var(--accent); }
        .flash-error { background: var(--danger-soft); color: var(--danger); }
        .badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .badge-enrolled { background: var(--accent-soft); color: var(--accent); }
        .badge-completed { background: #e6ebf5; color: #34508a; }
        .badge-cancelled { background: #eeece6; color: var(--muted); text-decoration: line-through; }
        .badge-full { background: var(--danger-soft); color: var(--danger); }
        .badge-free { background: var(--accent-soft); color: var(--accent); }
        .bar { height: 8px; background: #ecebe5; border-radius: 99px; overflow: hidden; min-width: 90px; }
        .bar > span { display: block; height: 100%; background: var(--accent); }
        .bar.warn > span { background: var(--warn); }
        .bar.full > span { background: var(--danger); }
        .occ { display: flex; align-items: center; gap: 10px; }
        .occ small { white-space: nowrap; color: var(--muted); }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 20px; }
        .stat { background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); padding: 14px 16px; }
        .stat b { display: block; font-size: 24px; }
        .stat span { color: var(--muted); font-size: 13px; }
        .pagination { margin-top: 16px; }
        .pagination nav { display: flex; gap: 8px; }
        .empty { text-align: center; color: var(--muted); padding: 30px; }
        @media (max-width: 720px) { .grid-2, .stats { grid-template-columns: 1fr 1fr; } }
    </style>
</head>
<body>
<header class="top">
    <div class="wrap">
        <a href="{{ route('courses.index') }}" class="brand">Kurzy&nbsp;&amp;&nbsp;přihlášky</a>
        <nav>
            <a href="{{ route('courses.index') }}" class="{{ request()->routeIs('courses.*') ? 'active' : '' }}">Kurzy</a>
            <a href="{{ route('participants.index') }}" class="{{ request()->routeIs('participants.*') ? 'active' : '' }}">Účastníci</a>
        </nav>
    </div>
</header>
<main class="wrap">
    @if (session('success'))
        <div class="flash flash-success">{{ session('success') }}</div>
    @endif
    @if ($errors->has('status'))
        <div class="flash flash-error">{{ $errors->first('status') }}</div>
    @endif

    @yield('content')
</main>
</body>
</html>
