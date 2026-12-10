<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>@yield('title', config('app.name', 'Afree-ERP'))</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #172033;
            background: #f5f7fb;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-width: 320px; min-height: 100vh; }
        a { color: inherit; text-decoration: none; }
        .app-shell { display: grid; grid-template-columns: 252px minmax(0, 1fr); min-height: 100vh; }
        .sidebar { display: flex; flex-direction: column; gap: 28px; padding: 26px 18px 20px; color: #d7deee; background: #172033; }
        .brand { display: flex; align-items: center; gap: 11px; color: #fff; font-size: 17px; font-weight: 750; letter-spacing: -.03em; }
        .brand-mark { display: grid; width: 35px; height: 35px; place-items: center; border-radius: 11px; color: #10251c; background: #8de0b2; font-size: 13px; font-weight: 850; }
        .nav-group { display: grid; gap: 7px; }
        .nav-label { margin: 0 10px 5px; color: #8e9bb1; font-size: 10px; font-weight: 750; letter-spacing: .13em; text-transform: uppercase; }
        .nav-link { display: flex; align-items: center; gap: 11px; min-height: 42px; padding: 0 11px; border-radius: 9px; color: #b7c1d3; font-size: 13px; }
        .nav-link:hover, .nav-link.active { color: #fff; background: #29364d; }
        .nav-icon { display: grid; width: 20px; place-items: center; color: #8de0b2; font-size: 15px; }
        .sidebar-footer { display: flex; align-items: center; gap: 9px; margin-top: auto; padding: 13px 10px; border-top: 1px solid #303c51; color: #aab5c8; font-size: 12px; }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; background: #35bd7b; box-shadow: 0 0 0 4px #35bd7b22; }
        .main-panel { min-width: 0; }
        .topbar { display: flex; min-height: 70px; align-items: center; justify-content: space-between; padding: 0 38px; border-bottom: 1px solid #e6eaf1; background: #fff; }
        .topbar-title { color: #536078; font-size: 13px; font-weight: 650; }
        .environment { padding: 7px 11px; border: 1px solid #dcefe4; border-radius: 999px; color: #23774d; background: #f0fbf4; font-size: 11px; font-weight: 700; }
        .content { width: min(1120px, 100%); margin: 0 auto; padding: 42px 38px 56px; }
        .eyebrow { color: #68758c; font-size: 10px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        .page-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; margin: 12px 0 30px; }
        h1 { margin: 0; color: #152039; font-size: clamp(26px, 3vw, 34px); letter-spacing: -.045em; }
        .page-description { max-width: 620px; margin: 10px 0 0; color: #6a7589; font-size: 14px; line-height: 1.65; }
        .status-pill { display: inline-flex; align-items: center; gap: 8px; padding: 9px 13px; border: 1px solid #dcefe4; border-radius: 999px; color: #23774d; background: #fff; font-size: 12px; font-weight: 700; white-space: nowrap; }
        .status-pill .status-dot { width: 7px; height: 7px; }
        .card-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .stat-card, .panel { border: 1px solid #e5e9f0; border-radius: 14px; background: #fff; box-shadow: 0 5px 20px #1c2a4210; }
        .stat-card { min-height: 142px; padding: 20px; }
        .stat-label { color: #748097; font-size: 12px; font-weight: 650; }
        .stat-value { display: block; margin-top: 14px; color: #172033; font-size: 21px; font-weight: 760; letter-spacing: -.03em; }
        .stat-note { display: block; margin-top: 7px; color: #8a94a7; font-size: 11px; }
        .section-heading { display: flex; align-items: center; justify-content: space-between; margin: 34px 0 13px; color: #263149; font-size: 15px; font-weight: 750; }
        .section-heading small { color: #8a94a7; font-size: 11px; font-weight: 550; }
        .module-list { display: grid; }
        .module-row { display: flex; align-items: center; justify-content: space-between; gap: 18px; padding: 17px 20px; border-bottom: 1px solid #edf0f5; }
        .module-row:last-child { border-bottom: 0; }
        .module-name { display: flex; align-items: center; gap: 12px; font-size: 13px; font-weight: 700; }
        .module-icon { display: grid; width: 34px; height: 34px; place-items: center; border-radius: 10px; color: #3c65ce; background: #eef3ff; font-size: 15px; }
        .module-subtitle { display: block; margin-top: 4px; color: #8691a3; font-size: 11px; font-weight: 450; }
        .module-link { padding: 8px 12px; border: 1px solid #dfe5ee; border-radius: 8px; color: #3d5ca7; background: #fff; font-size: 11px; font-weight: 700; }
        .module-link:hover { border-color: #b7c8f1; background: #f7f9ff; }
        .empty-state { padding: 25px 20px; color: #758197; font-size: 13px; line-height: 1.6; }
        .page-footer { margin-top: 28px; color: #9099a9; font-size: 11px; }
        @media (max-width: 760px) {
            .app-shell { grid-template-columns: 1fr; }
            .sidebar { gap: 16px; padding: 15px 18px; }
            .nav-group { display: flex; align-items: center; flex-wrap: wrap; gap: 6px; }
            .nav-label, .sidebar-footer { display: none; }
            .nav-link { min-height: 36px; padding: 0 9px; font-size: 12px; }
            .topbar { min-height: 56px; padding: 0 18px; }
            .content { padding: 28px 18px 40px; }
            .card-grid { grid-template-columns: 1fr; gap: 10px; }
            .stat-card { min-height: 112px; }
            .page-heading { display: block; }
            .page-heading .status-pill { margin-top: 18px; }
        }
    </style>
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="/">
            <span class="brand-mark">AF</span>
            <span>Afree-ERP</span>
        </a>
        <nav class="nav-group" aria-label="Navigation principale">
            <p class="nav-label">Espace de travail</p>
            <a class="nav-link{{ request()->routeIs('dashboard') ? ' active' : '' }}" href="/">
                <span class="nav-icon" aria-hidden="true">⌂</span>
                <span>Vue d’ensemble</span>
            </a>
        </nav>
        @if ($navigation !== [])
            <nav class="nav-group" aria-label="Modules actifs">
                <p class="nav-label">Modules actifs</p>
                @foreach ($navigation as $item)
                    <a class="nav-link{{ request()->is(ltrim($item->path, '/')) ? ' active' : '' }}" href="{{ $item->path }}">
                        <span class="nav-icon" aria-hidden="true">◈</span>
                        <span>{{ $item->label }}</span>
                    </a>
                @endforeach
            </nav>
        @endif
        <div class="sidebar-footer">
            <span class="status-dot" aria-hidden="true"></span>
            <span>Socle opérationnel</span>
        </div>
    </aside>
    <div class="main-panel">
        <header class="topbar">
            <span class="topbar-title">{{ config('app.name', 'Afree-ERP') }}</span>
            <span class="environment">Environnement de test</span>
        </header>
        <main class="content">
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
