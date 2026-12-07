@props(['title' => 'Dashboard'])
@php
    $user = auth()->user();
    $pendingCount = $user->can('leaflets.approve') ? \App\Models\Leaflet::where('status', 'pending')->count() : 0;
    $nav = [
        ['section' => 'Overview'],
        ['route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'icon' => 'bi-grid-1x2', 'label' => 'Dashboard', 'can' => 'dashboard.view'],
        ['section' => 'Leaflets'],
        ['route' => 'admin.leaflets.index', 'match' => 'admin.leaflets.*', 'icon' => 'bi-files', 'label' => $user->can('leaflets.view-any') ? 'All Leaflets' : 'My Leaflets', 'can' => ['leaflets.view-any', 'leaflets.create']],
        ['route' => 'admin.leaflets.create', 'match' => 'admin.leaflets.create', 'icon' => 'bi-plus-square', 'label' => 'Register Leaflet', 'can' => 'leaflets.create', 'exact' => true],
        ['route' => 'admin.approvals.index', 'match' => 'admin.approvals.*', 'icon' => 'bi-check2-square', 'label' => 'Approval Queue', 'can' => 'leaflets.approve', 'count' => $pendingCount],
        ['route' => 'admin.verifications.index', 'match' => 'admin.verifications.*', 'icon' => 'bi-shield-check', 'label' => 'Verification History', 'can' => ['verifications.view-any', 'verifications.view-own']],
        ['section' => 'Administration'],
        ['route' => 'admin.categories.index', 'match' => 'admin.categories.*', 'icon' => 'bi-tags', 'label' => 'Categories', 'can' => 'categories.manage'],
        ['route' => 'admin.users.index', 'match' => 'admin.users.*', 'icon' => 'bi-people', 'label' => 'Staff Management', 'can' => 'users.manage'],
        ['route' => 'admin.roles.index', 'match' => 'admin.roles.*', 'icon' => 'bi-person-lock', 'label' => 'Roles & Permissions', 'can' => 'roles.manage'],
        ['route' => 'admin.reports.index', 'match' => 'admin.reports.*', 'icon' => 'bi-bar-chart-line', 'label' => 'Reports', 'can' => 'reports.view'],
        ['route' => 'admin.audit.index', 'match' => 'admin.audit.*', 'icon' => 'bi-journal-text', 'label' => 'Audit Logs', 'can' => 'audit.view'],
        ['route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'icon' => 'bi-gear', 'label' => 'Settings', 'can' => 'settings.manage'],
    ];
    // Drop section headings that would have no visible links beneath them.
    $visible = [];
    foreach ($nav as $item) {
        if (isset($item['section'])) { $visible[] = $item; continue; }
        if ($user->canAny((array) $item['can'])) { $visible[] = $item; }
    }
    $visible = array_values(array_filter($visible, function ($item, $i) use ($visible) {
        return ! isset($item['section']) || (isset($visible[$i + 1]) && ! isset($visible[$i + 1]['section']));
    }, ARRAY_FILTER_USE_BOTH));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ $settings->get('institution_short_name') ?: $settings->get('institution_name') }} Admin</title>
    @if ($settings->logoUrl())<link rel="icon" href="{{ $settings->logoUrl() }}">@endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand-style />
    @stack('head')
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar" aria-label="Main navigation">
        <a href="{{ route('admin.dashboard') }}" class="sidebar-brand">
            <x-brand-logo />
            <div class="min-w-0">
                <div class="name text-truncate">{{ $settings->get('institution_short_name') ?: $settings->get('institution_name') }}</div>
                <div class="sub">Leaflet Verification</div>
            </div>
        </a>
        <nav class="sidebar-nav">
            @foreach ($visible as $item)
                @if (isset($item['section']))
                    <div class="nav-section">{{ $item['section'] }}</div>
                @else
                    @php
                        $active = request()->routeIs($item['match']) && ! (($item['route'] === 'admin.leaflets.index') && request()->routeIs('admin.leaflets.create'));
                    @endphp
                    <a href="{{ route($item['route']) }}" class="nav-link {{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif>
                        <i class="bi {{ $item['icon'] }}"></i>
                        <span>{{ $item['label'] }}</span>
                        @if (! empty($item['count']))<span class="count">{{ $item['count'] }}</span>@endif
                    </a>
                @endif
            @endforeach
            <div class="nav-section">Public</div>
            <a href="{{ route('home') }}" class="nav-link" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i><span>Verification Portal</span></a>
        </nav>
        <div class="sidebar-footer">Signed in as {{ $user->primaryRoleName() }}</div>
    </aside>
    <div class="sidebar-backdrop"></div>

    <div class="admin-main">
        <header class="topbar">
            <button class="btn btn-light btn-icon d-lg-none" type="button" data-toggle-sidebar aria-label="Open menu"><i class="bi bi-list fs-5"></i></button>
            @canany(['leaflets.view-any', 'leaflets.create'])
                <form class="search d-none d-md-block" action="{{ route('admin.leaflets.index') }}" method="GET" role="search">
                    <i class="bi bi-search"></i>
                    <input type="search" name="search" class="form-control" placeholder="Search leaflets by title or reference…" value="{{ request()->routeIs('admin.leaflets.index') ? request('search') : '' }}" aria-label="Search leaflets">
                </form>
            @endcanany
            <div class="ms-auto d-flex align-items-center gap-2">
                @can('leaflets.create')
                    <a href="{{ route('admin.leaflets.create') }}" class="btn btn-primary btn-sm d-none d-sm-inline-flex align-items-center gap-1"><i class="bi bi-plus-lg"></i> New Leaflet</a>
                @endcan
                <div class="dropdown">
                    <button class="btn btn-link text-decoration-none d-flex align-items-center gap-2 p-1" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="avatar">{{ $user->initials() }}</span>
                        <span class="d-none d-md-block text-start lh-sm">
                            <span class="d-block fw-semibold text-dark small">{{ $user->name }}</span>
                            <span class="d-block text-muted" style="font-size:.72rem">{{ $user->primaryRoleName() }}</span>
                        </span>
                        <i class="bi bi-chevron-down small text-muted d-none d-md-block"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="min-width: 220px">
                        <li class="px-3 py-2 small text-muted">{{ $user->email }}</li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('admin.profile.edit') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item" href="{{ route('home') }}" target="_blank" rel="noopener"><i class="bi bi-globe me-2"></i>Public Portal</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Sign out</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="admin-content">
            <x-flash />
            {{ $slot }}
        </main>

        <footer class="admin-footer d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; {{ now()->year }} {{ $settings->get('institution_name') }}</span>
            <span>{{ $settings->get('portal_title') }}</span>
        </footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
