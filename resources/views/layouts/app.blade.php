<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Espace de travail') | Jokalante Réclamation</title>
    <link rel="preconnect" href="https://googleapis.com">
    <link rel="preconnect" href="https://gstatic.com" crossorigin>
    <link href="https://googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
    @stack('head-scripts')
</head>
<body class="app-page">
@php
    $user = auth()->user();
    $isAdmin = ($user->role === 'super_admin');
    $complaintsCount = $complaintsCount ?? 0;
    $overdueCount = $overdueCount ?? 0;
@endphp

<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <img src="{{ asset('assets/jokalante-logo-v2.png') }}" alt="Jokalante" width="43" height="34">
            <span>Jokalante Réclamation</span>
        </a>
        <div class="workspace-label">ESPACE CLIENT</div>
        <nav class="side-nav" aria-label="Navigation principale">
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                <span class="nav-icon">◫</span><span>Vue d’ensemble</span>
            </a>
            <a class="{{ request()->routeIs('complaints.*') ? 'active' : '' }}" href="{{ route('complaints.index') }}">
                <span class="nav-icon">▤</span><span>Réclamations</span>
                <b class="nav-count">{{ $complaintsCount }}</b>
            </a>
            <a class="{{ request()->routeIs('clients.*') ? 'active' : '' }}" href="{{ route('clients.index') }}">
                <span class="nav-icon">♙</span><span>Plaignants & clients</span>
            </a>
            <a class="{{ request()->routeIs('categories') ? 'active' : '' }}" href="{{ route('categories') }}">
                <span class="nav-icon">◈</span><span>Catégories & urgence</span>
            </a>

            @if ($isAdmin)
                <div class="nav-section">PILOTAGE</div>
                <a class="{{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
                    <span class="nav-icon">♧</span><span>Équipe</span>
                </a>
                <a class="{{ request()->routeIs('reports') ? 'active' : '' }}" href="{{ route('reports') }}">
                    <span class="nav-icon">▥</span><span>Rapports & exports</span>
                </a>
                <a class="{{ request()->routeIs('audit') ? 'active' : '' }}" href="{{ route('audit') }}">
                    <span class="nav-icon">◷</span><span>Journal d’audit</span>
                </a>
            @endif

            <div class="nav-section">SUIVI</div>
            <a class="{{ request()->routeIs('notifications') ? 'active' : '' }}" href="{{ route('notifications') }}">
                <span class="nav-icon">♧</span><span>Alertes SLA</span>
                @if ($overdueCount)
                    <b class="nav-count">{{ $overdueCount }}</b>
                @endif
            </a>
        </nav>

        <div class="sidebar-bottom">
            <div class="sidebar-help">
                <span class="help-icon">?</span>
                <div><strong>Besoin d’aide ?</strong><small>Votre espace de travail</small></div>
            </div>
            <div class="sidebar-version">Jokalante Réclamations <span>v1.0</span></div>
        </div>
    </aside>

    <main class="main-area">
        <header class="topbar">
            <button type="button" class="icon-button menu-toggle" data-menu-toggle aria-label="Ouvrir le menu">☰</button>
            <div class="breadcrumbs">Espace de travail <span>/</span> <strong>@yield('title', 'Vue d’ensemble')</strong></div>
            <div class="topbar-right">
                <a class="topbar-alert {{ $overdueCount ? 'has-alert' : '' }}" href="{{ route('notifications') }}" aria-label="{{ $overdueCount }} alerte(s) SLA">
                    ♧@if ($overdueCount)<i>{{ $overdueCount }}</i>@endif
                </a>
                <span class="topbar-divider"></span>
                <div class="user-menu">
                    <span class="avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    <span class="user-meta">
                        <strong>{{ $user->name }}</strong>
                        <small>{{ $isAdmin ? 'Super Admin' : ($user->role === 'requester' ? 'Demandeur' : 'Agent de traitement') }}</small>
                    </span>
                </div>
                <form method="post" action="{{ route('logout') }}" class="logout-form">
                    @csrf
                    <button type="submit" class="logout-button" title="Déconnexion" aria-label="Déconnexion">↪</button>
                </form>
            </div>
        </header>

        <div class="page-content">
            @if (session('success'))
                <div class="alert alert-success" role="status">
                    {{ session('success') }}
                    <button type="button" data-dismiss aria-label="Fermer">×</button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-error" role="alert">
                    {{ session('error') }}
                    <button type="button" data-dismiss aria-label="Fermer">×</button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

@stack('body-scripts')

<script src="{{ asset('assets/app.js') }}" defer></script>
</body>
</html>
