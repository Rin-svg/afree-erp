<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title>@yield('title', config('app.name', 'Afree-ERP'))</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('afree-mark.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Inter:300,400,500,600&amp;display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Caveat:700&amp;display=swap">
    @yield('head')
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #1b2540;
            background: #f7f6f7;
            font-synthesis: none;
            text-rendering: optimizeLegibility;
            --muted: #74717a;
            --line: #e9e5e9;
            --green: #2e9b69;
            --plum: #714b67;
        }
        * { box-sizing: border-box; }
        body { margin: 0; min-width: 320px; min-height: 100vh; background: #f7f6f7; }
        a { color: inherit; text-decoration: none; }
        a:focus-visible { outline: 3px solid #b68da9; outline-offset: 3px; }
        .app-shell { min-height: 100vh; }
        .app-header { position: sticky; top: 0; z-index: 20; display: flex; min-height: 80px; align-items: center; justify-content: space-between; gap: clamp(18px, 3vw, 42px); padding: 0 clamp(24px, 6vw, 90px); border-bottom: 1px solid #e8e4e8; background: #fff; }
        .brand { display: flex; flex: 0 0 auto; align-items: center; gap: 12px; color: #29252d; font-size: 19px; font-weight: 720; letter-spacing: -.04em; }
        .brand-mark { display: grid; width: 42px; height: 42px; place-items: center; border: 1px solid #68415f; border-radius: 11px; color: #fff; background: #714b67; box-shadow: 0 3px 8px #714b6726; }
        .brand-name small { display: block; margin-top: 3px; color: #8d8790; font-size: 8px; font-weight: 550; letter-spacing: .1em; text-transform: uppercase; }
        .primary-nav { display: flex; min-width: 0; height: 80px; flex: 1; align-items: center; justify-content: center; gap: clamp(12px, 2.5vw, 42px); overflow-x: auto; scrollbar-width: thin; }
        .nav-link { position: relative; display: inline-flex; flex: 0 0 auto; align-items: center; min-height: 100%; padding: 0 2px; color: #3c3942; font-size: 14px; font-weight: 520; transition: color .18s ease; }
        .nav-link:hover { color: #714b67; }
        .nav-link.active { color: #714b67; font-weight: 680; }
        .nav-icon { display: none; }
        .header-actions { display: flex; flex: 0 0 auto; align-items: center; gap: 12px; }
        .status-dot { width: 7px; height: 7px; flex: 0 0 auto; border-radius: 50%; background: #48ce8a; box-shadow: 0 0 0 4px #48ce8a20; }
        .main-panel { min-width: 0; }
        .environment { display: inline-flex; align-items: center; gap: 7px; padding: 7px 10px; border: 1px solid #e9dfe7; border-radius: 6px; color: #68435e; background: #faf6f9; font-size: 10px; font-weight: 650; }
        .environment .status-dot { width: 6px; height: 6px; box-shadow: none; }
        .user-avatar { display: grid; width: 31px; height: 31px; place-items: center; overflow: hidden; border: 1px solid #e8dfe6; border-radius: 50%; color: #fff; background: #8c6c84; font-size: 10px; font-weight: 700; }
        .user-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .account-controls { display: flex; align-items: center; gap: 10px; }
        .account-name { max-width: 130px; overflow: hidden; color: #514a54; font-size: 11px; font-weight: 600; text-overflow: ellipsis; white-space: nowrap; }
        .logout-form { margin: 0; }
        .logout-button { padding: 7px 10px; border: 1px solid #e9e5e9; border-radius: 6px; color: #68435e; background: #fff; cursor: pointer; font-size: 10px; font-weight: 650; }
        .logout-button:hover { border-color: #d7c8d4; background: #faf6f9; }
        .content { width: min(1240px, 100%); margin: 0 auto; padding: clamp(25px, 4vw, 44px) clamp(20px, 4vw, 58px) 52px; }
        .content-dashboard { width: 100%; max-width: none; padding: 0; }
        .landing-hero { position: relative; display: grid; min-height: 405px; place-items: center; overflow: hidden; padding: 52px 24px 76px; background: #fff; text-align: center; }
        .landing-copy { position: relative; z-index: 1; width: min(1200px, 100%); margin: auto; }
        .landing-kicker { display: inline-flex; align-items: center; gap: 8px; margin: 0 0 13px; color: #77717b; font-size: 10px; font-weight: 650; letter-spacing: .11em; text-transform: uppercase; }
        .landing-kicker .status-dot { width: 6px; height: 6px; }
        .landing-title { margin: 0; color: #121827; font-family: Caveat, "Segoe Print", cursive; font-size: clamp(48px, 6vw, 80px); font-weight: 700; letter-spacing: -.025em; line-height: 1.05; }
        .landing-highlight { position: relative; z-index: 0; display: inline-block; white-space: nowrap; }
        .landing-highlight::before { position: absolute; z-index: -1; top: 43%; right: -.025em; left: -.04em; height: .53em; border-radius: 999px 35% 999px 42%; background: #ffb22f; content: ""; transform: rotate(-1.5deg); }
        .landing-tagline { position: relative; display: inline-block; margin: 15px 0 0; color: #151927; font-family: Caveat, "Segoe Print", cursive; font-size: clamp(32px, 4vw, 48px); font-weight: 700; line-height: 1.15; }
        .landing-tagline::after { position: absolute; right: 7%; bottom: -3px; left: 51%; height: 7px; border-radius: 50%; background: #22b7e9; content: ""; transform: rotate(-2deg); }
        .landing-description { max-width: 640px; margin: 21px auto 0; color: #625e67; font-size: 14px; line-height: 1.7; }
        .landing-actions { display: flex; justify-content: center; gap: 14px; margin-top: 24px; }
        .landing-button { display: inline-flex; min-height: 48px; align-items: center; justify-content: center; padding: 0 22px; border: 1px solid transparent; border-radius: 7px; font-size: 13px; font-weight: 650; transition: background .18s ease, box-shadow .18s ease, transform .18s ease; }
        .landing-button:hover { transform: translateY(-1px); }
        .landing-button-primary { color: #fff; background: #805a78; box-shadow: 0 4px 11px #714b6726; }
        .landing-button-primary:hover { background: #714b67; box-shadow: 0 6px 15px #714b6733; }
        .landing-button-secondary { border-color: #efedf0; color: #68435e; background: #f7f6f7; }
        .landing-button-secondary:hover { background: #f0edf0; }
        .landing-note { position: absolute; right: clamp(24px, 8vw, 125px); bottom: 20px; display: grid; justify-items: center; color: #795773; font-family: Caveat, "Segoe Print", cursive; font-size: 25px; font-weight: 700; line-height: 1; transform: rotate(-5deg); }
        .landing-note svg { position: absolute; right: 100%; bottom: 20px; width: 68px; height: 65px; overflow: visible; transform: rotate(5deg); }
        .launcher-section { position: relative; z-index: 0; margin: 0 -58px; padding: 70px 58px 54px; border-radius: 45% 45% 0 0 / 80px 80px 0 0; background: #f2f2f4; }
        .launcher-heading { margin: 0 auto 30px; text-align: center; }
        .launcher-heading h2 { margin: 0; color: #171d2b; font-size: 24px; font-weight: 650; letter-spacing: -.035em; }
        .launcher-heading p { margin: 8px 0 0; color: #77727b; font-size: 12px; }
        .content-dashboard .launcher-section .module-grid { grid-template-columns: repeat(6, minmax(0, 1fr)); max-width: 1120px; margin: 0 auto; gap: 27px 14px; }
        .content-dashboard .launcher-section .module-card { min-height: 145px; align-items: center; gap: 13px; padding: 8px 5px 12px; border: 0; text-align: center; }
        .content-dashboard .launcher-section .module-card:hover { border: 0; background: transparent; box-shadow: none; }
        .content-dashboard .launcher-section .module-icon { width: 100px; height: 100px; border: 0; border-radius: 6px; color: #714b67; background: #fff; box-shadow: 0 9px 18px #241b2614; transition: transform .18s ease, box-shadow .18s ease; }
        .content-dashboard .launcher-section .module-card:hover .module-icon { transform: translateY(-3px); box-shadow: 0 13px 22px #241b2620; }
        .content-dashboard .launcher-section .module-icon svg { width: 48px; height: 48px; }
        .content-dashboard .launcher-section .module-card:nth-child(6n + 2) .module-icon { color: #06a78f; }
        .content-dashboard .launcher-section .module-card:nth-child(6n + 3) .module-icon { color: #08718e; }
        .content-dashboard .launcher-section .module-card:nth-child(6n + 4) .module-icon { color: #dc8d31; }
        .content-dashboard .launcher-section .module-card:nth-child(6n + 5) .module-icon { color: #1386c5; }
        .content-dashboard .launcher-section .module-card:nth-child(6n) .module-icon { color: #a55382; }
        .content-dashboard .launcher-section .module-name { color: #171d2b; font-size: 14px; font-weight: 600; }
        .content-dashboard .launcher-section .module-subtitle,
        .content-dashboard .launcher-section .module-arrow { display: none; }
        .status-section { width: min(1240px, 100%); margin: 0 auto; padding: 35px clamp(20px, 4vw, 58px) 48px; }
        .status-section .section-heading { margin-top: 0; }
        .eyebrow { color: #7a737e; font-size: 9px; font-weight: 820; letter-spacing: .16em; text-transform: uppercase; }
        h1 { margin: 0; color: #29242c; font-size: clamp(25px, 3vw, 34px); font-weight: 720; letter-spacing: -.045em; line-height: 1.12; }
        .page-description { max-width: 620px; margin: 10px 0 0; color: #69636d; font-size: 13px; line-height: 1.7; }
        .welcome-hero { position: relative; display: flex; min-height: 250px; align-items: center; justify-content: space-between; gap: 24px; overflow: hidden; margin: 0 0 22px; padding: 30px 0 28px; border-bottom: 1px solid #e9e4e9; color: #342d36; background: transparent; }
        .welcome-hero::before, .welcome-hero::after { position: absolute; width: 255px; height: 255px; border: 1px solid #714b6718; border-radius: 50%; content: ""; pointer-events: none; }
        .welcome-hero::before { top: -170px; right: 95px; box-shadow: 0 0 0 25px #714b6708, 0 0 0 50px #714b6705; }
        .welcome-hero::after { right: -130px; bottom: -205px; width: 320px; height: 320px; box-shadow: 0 0 0 25px #714b6708, 0 0 0 50px #714b6705; }
        .hero-copy { position: relative; z-index: 1; max-width: 600px; }
        .hero-kicker { display: inline-flex; align-items: center; gap: 8px; margin-bottom: 15px; color: #714b67; font-size: 10px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .hero-kicker .status-dot { width: 6px; height: 6px; }
        .welcome-hero h1 { color: #342d36; font-size: clamp(34px, 4.4vw, 48px); letter-spacing: -.055em; }
        .welcome-hero .page-description { color: #6e6771; }
        .hero-meta { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 19px; }
        .hero-tag { padding: 6px 9px; border: 1px solid #e8e0e7; border-radius: 5px; color: #665c68; background: #fff; font-size: 9px; font-weight: 600; }
        .hero-visual { position: relative; z-index: 1; display: grid; width: 190px; min-width: 150px; height: 150px; place-items: center; }
        .hero-orbit { position: absolute; width: 138px; height: 138px; border: 1px solid #714b6733; border-radius: 50%; box-shadow: 0 0 0 17px #714b6708, 0 0 0 34px #714b6705; }
        .hero-orbit::before, .hero-orbit::after { position: absolute; border-radius: 50%; background: #d69a58; content: ""; }
        .hero-orbit::before { top: 13px; right: 18px; width: 8px; height: 8px; }
        .hero-orbit::after { bottom: 20px; left: 7px; width: 5px; height: 5px; background: #8fabc2; }
        .hero-center { display: grid; width: 72px; height: 72px; place-items: center; border: 1px solid #68415f; border-radius: 19px; color: #fff; background: #714b67; box-shadow: 0 8px 18px #714b672b; }
        .status-pill { display: inline-flex; align-items: center; gap: 8px; padding: 8px 11px; border: 1px solid #d9eee2; border-radius: 999px; color: #23774d; background: #f5fcf7; font-size: 10px; font-weight: 720; white-space: nowrap; }
        .status-pill .status-dot { width: 6px; height: 6px; box-shadow: none; }
        .card-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; }
        .stat-card, .panel { border: 1px solid #e9e5e9; border-radius: 9px; background: #fff; box-shadow: 0 2px 8px #2c233008; }
        .stat-card { position: relative; min-height: 142px; overflow: hidden; padding: 19px 20px; transition: border-color .18s ease, box-shadow .18s ease; }
        .stat-card:hover { border-color: #d9cbd6; box-shadow: 0 5px 15px #2c23300d; }
        .stat-card::after { position: absolute; right: -23px; bottom: -37px; width: 105px; height: 105px; border-radius: 50%; background: var(--card-glow, #f3edf2); content: ""; }
        .stat-card:nth-child(2) { --card-glow: #eff6ef; }
        .stat-card:nth-child(3) { --card-glow: #fbf2e9; }
        .stat-top { display: flex; align-items: center; justify-content: space-between; }
        .stat-label { color: #77717b; font-size: 10px; font-weight: 650; }
        .stat-icon { display: grid; width: 32px; height: 32px; place-items: center; border-radius: 8px; color: #714b67; background: #f3edf2; }
        .stat-card:nth-child(2) .stat-icon { color: #2f9461; background: #eaf8ef; }
        .stat-card:nth-child(3) .stat-icon { color: #c47737; background: #fff2e5; }
        .stat-value { position: relative; z-index: 1; display: block; margin-top: 14px; color: #302a33; font-size: 19px; font-weight: 700; letter-spacing: -.025em; }
        .stat-note { position: relative; z-index: 1; display: block; margin-top: 6px; color: #88828c; font-size: 10px; }
        .section-heading { display: flex; align-items: end; justify-content: space-between; gap: 16px; margin: 33px 0 13px; color: #342e37; font-size: 14px; font-weight: 700; letter-spacing: -.015em; }
        .section-heading small { color: #89828c; font-size: 10px; font-weight: 520; letter-spacing: 0; }
        .module-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(145px, 1fr)); gap: 12px; }
        .module-card { display: flex; min-height: 142px; flex-direction: column; align-items: flex-start; gap: 12px; padding: 16px; border: 1px solid transparent; border-radius: 9px; background: transparent; transition: border-color .18s ease, background .18s ease, box-shadow .18s ease; }
        .module-card:hover { border-color: #e9e4e9; background: #fff; box-shadow: 0 4px 14px #2c23300d; }
        .module-icon { display: grid; width: 48px; height: 48px; flex: 0 0 auto; place-items: center; border: 1px solid #e8dfe7; border-radius: 12px; color: #714b67; background: #f5eff4; box-shadow: 0 3px 7px #3828390a; }
        .module-card:nth-child(4n + 2) .module-icon { border-color: #dfe9df; color: #57825e; background: #eff6ef; }
        .module-card:nth-child(4n + 3) .module-icon { border-color: #f0e2d4; color: #b1723b; background: #fbf2e9; }
        .module-card:nth-child(4n + 4) .module-icon { border-color: #dce5ed; color: #577d9b; background: #eff4f8; }
        .module-copy { min-width: 0; flex: 1; }
        .module-name { display: block; color: #37313a; font-size: 11px; font-weight: 680; }
        .module-subtitle { display: block; overflow: hidden; margin-top: 5px; color: #88828c; font-size: 9px; font-weight: 500; text-overflow: ellipsis; }
        .module-arrow { display: none; }
        .empty-state { display: flex; align-items: center; gap: 14px; padding: 22px; color: #6e6872; font-size: 11px; line-height: 1.7; }
        .empty-icon { display: grid; width: 40px; height: 40px; flex: 0 0 auto; place-items: center; border-radius: 9px; color: #714b67; background: #f3edf2; }
        .page-footer { margin-top: 24px; color: #918a94; font-size: 9px; }
        .test-summary { display: flex; align-items: center; gap: 13px; margin-top: 21px; padding: 16px 18px; border: 1px solid #dcefe4; border-radius: 13px; color: #296e4b; background: linear-gradient(100deg, #f2fbf5, #fff); font-size: 11px; line-height: 1.6; }
        .test-summary-icon { display: grid; width: 35px; height: 35px; flex: 0 0 auto; place-items: center; border-radius: 11px; color: #fff; background: #41aa75; }
        .test-summary strong { display: block; margin-bottom: 2px; color: #245c40; font-size: 11px; }
        .module-link { display: inline-flex; align-items: center; gap: 7px; padding: 8px 11px; border: 1px solid #e3d8e1; border-radius: 6px; color: #68435e; background: #fff; font-size: 10px; font-weight: 650; transition: border-color .18s ease, background .18s ease; }
        .module-link:hover { border-color: #c8b3c3; background: #faf6f9; }
        @media (max-width: 900px) {
            .app-header { gap: 14px; padding-right: 22px; padding-left: 22px; }
            .primary-nav { gap: 16px; }
            .nav-link { font-size: 12px; }
            .hero-visual { width: 145px; }
            .content { padding-right: 28px; padding-left: 28px; }
            .content-dashboard { padding: 0; }
            .launcher-section { margin-right: -28px; margin-left: -28px; padding-right: 28px; padding-left: 28px; }
            .content-dashboard .launcher-section .module-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        @media (max-width: 700px) {
            .app-header { flex-wrap: wrap; gap: 0; padding: 10px 17px 0; }
            .brand { min-height: 42px; font-size: 16px; }
            .brand-mark { width: 36px; height: 36px; }
            .header-actions { margin-left: auto; }
            .primary-nav { order: 3; flex-basis: 100%; height: 44px; margin-top: 5px; justify-content: flex-start; gap: 22px; }
            .nav-link { min-height: 100%; padding: 0; font-size: 11px; }
            .environment { padding: 6px 8px; font-size: 9px; }
            .content { padding: 23px 17px 36px; }
            .content-dashboard { padding: 0; }
            .landing-hero { min-height: 390px; padding: 40px 18px 78px; }
            .landing-title { font-size: clamp(43px, 10vw, 62px); }
            .landing-tagline { margin-top: 13px; }
            .landing-description { max-width: 460px; font-size: 13px; }
            .landing-actions { gap: 9px; }
            .landing-button { min-height: 44px; padding: 0 14px; font-size: 11px; }
            .landing-note { right: 24px; bottom: 14px; font-size: 21px; }
            .landing-note svg { width: 44px; height: 48px; }
            .launcher-section { margin-right: -17px; margin-left: -17px; padding: 48px 17px 38px; border-radius: 25% 25% 0 0 / 35px 35px 0 0; }
            .launcher-heading { margin-bottom: 20px; }
            .launcher-heading h2 { font-size: 20px; }
            .content-dashboard .launcher-section .module-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px 5px; }
            .content-dashboard .launcher-section .module-card { min-height: 118px; gap: 9px; padding: 6px 2px; }
            .content-dashboard .launcher-section .module-icon { width: 70px; height: 70px; }
            .content-dashboard .launcher-section .module-icon svg { width: 38px; height: 38px; }
            .content-dashboard .launcher-section .module-name { font-size: 11px; }
            .status-section { padding: 27px 17px 35px; }
            .welcome-hero { min-height: 210px; padding: 22px 0; }
            .hero-visual { position: absolute; right: -36px; width: 125px; opacity: .4; }
            .hero-copy { max-width: 84%; }
            .welcome-hero h1 { font-size: clamp(31px, 8vw, 40px); }
            .card-grid { grid-template-columns: 1fr; gap: 9px; }
            .stat-card { min-height: 112px; }
            .section-heading { align-items: flex-start; flex-direction: column; gap: 5px; }
        }
        @media (max-width: 380px) {
            .environment { font-size: 0; }
            .environment .status-dot { width: 8px; height: 8px; }
            .landing-actions { flex-direction: column; align-items: center; }
            .landing-button { width: min(260px, 100%); }
            .content-dashboard .launcher-section .module-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { scroll-behavior: auto !important; transition-duration: .01ms !important; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/shared.css') }}">
</head>
<body>
<div class="app-shell">
    <a class="skip-link" href="#main-content">{{ __('ui.common.skip_to_content') }}</a>
    <header class="app-header">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark" aria-hidden="true">
                <img src="{{ asset('afree-mark.svg') }}" width="24" height="24" alt="">
            </span>
            <span class="brand-name">Afree-ERP<small>{{ __('ui.brand.tagline') }}</small></span>
        </a>
        <nav class="primary-nav" aria-label="{{ __('ui.nav.main') }}">
            <a class="nav-link{{ request()->routeIs('dashboard') ? ' active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <span>{{ __('ui.nav.dashboard') }}</span>
            </a>
            <details class="nav-group" @if (request()->routeIs('account.*')) open @endif>
                <summary>{{ __('ui.nav.account') }}</summary>
                <div class="nav-dropdown">
                    <a href="{{ route('account.profile') }}" @if (request()->routeIs('account.profile*')) aria-current="page" @endif>{{ __('ui.nav.profile') }}</a>
                    <a href="{{ route('account.security') }}" @if (request()->routeIs('account.security*')) aria-current="page" @endif>{{ __('ui.nav.security') }}</a>
                    <a href="{{ route('account.api-tokens') }}" @if (request()->routeIs('account.api-tokens*')) aria-current="page" @endif>{{ __('ui.nav.tokens') }}</a>
                </div>
            </details>
            @if (count($navigation) > 0)
                <details class="nav-group">
                    <summary>{{ __('ui.nav.applications') }}</summary>
                    <div class="nav-dropdown">
                        @include('components.navigation-items', ['items' => $navigation])
                    </div>
                </details>
            @endif
            @if (auth()->user()->can('base.organization.manage') || auth()->user()->can('base.users.manage') || auth()->user()->can('base.roles.manage'))
                <details class="nav-group" @if (request()->routeIs('admin.*')) open @endif>
                    <summary>{{ __('ui.nav.administration') }}</summary>
                    <div class="nav-dropdown">
                        @can('base.organization.manage')
                            <a href="{{ route('admin.organization') }}" @if (request()->routeIs('admin.organization*')) aria-current="page" @endif>{{ __('ui.nav.organization') }}</a>
                        @endcan
                        @can('base.users.manage')
                            <a href="{{ route('admin.users') }}" @if (request()->routeIs('admin.users*')) aria-current="page" @endif>{{ __('ui.nav.users') }}</a>
                        @endcan
                        @can('base.roles.manage')
                            <a href="{{ route('admin.roles') }}" @if (request()->routeIs('admin.roles*')) aria-current="page" @endif>{{ __('ui.nav.roles') }}</a>
                        @endcan
                    </div>
                </details>
            @endif
        </nav>
        <div class="header-actions">
            @include('components.locale-switcher')
            <span class="environment"><span class="status-dot" aria-hidden="true"></span>{{ __('ui.nav.environment') }}</span>
            <div class="account-controls">
                <span class="user-avatar" aria-hidden="true">
                    @if (auth()->user()->profile_photo_path)
                        <img src="{{ route('account.profile.photo') }}" alt="">
                    @else
                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 2)) }}
                    @endif
                </span>
                <span class="account-name">{{ auth()->user()->name }}</span>
                <form class="logout-form" method="post" action="{{ route('logout') }}">
                    @csrf
                    <button class="logout-button" type="submit">{{ __('ui.nav.logout') }}</button>
                </form>
            </div>
        </div>
    </header>
    @hasSection('breadcrumb')
        <nav class="breadcrumbs" aria-label="{{ __('ui.breadcrumb.label') }}">
            <a href="{{ route('dashboard') }}">{{ __('ui.breadcrumb.home') }}</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">@yield('breadcrumb')</span>
        </nav>
    @endif
    <main class="content{{ request()->routeIs('dashboard') ? ' content-dashboard' : '' }}" id="main-content" tabindex="-1">
        @yield('content')
    </main>
</div>
<script>
    (() => {
        const groups = Array.from(document.querySelectorAll('.nav-group'));
        const closeGroups = (except = null) => groups.forEach((group) => {
            if (group !== except) group.open = false;
        });

        groups.forEach((group) => group.addEventListener('toggle', () => {
            if (group.open) closeGroups(group);
        }));

        document.addEventListener('click', (event) => {
            if (!(event.target instanceof Element) || !event.target.closest('.nav-group')) closeGroups();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') return;

            const openGroup = groups.find((group) => group.open);
            if (!openGroup) return;

            closeGroups();
            openGroup.querySelector('summary')?.focus();
        });
    })();
</script>
</body>
</html>
