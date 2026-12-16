<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'RashTech') · RashTech Gadget Repair</title>
    <link rel="icon" href="{{ asset('images/rashtech-logo.jpg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/rashtech.css') }}" rel="stylesheet">
    <link href="{{ asset('css/rashtech-ui.css') }}" rel="stylesheet">
    @stack('head')
</head>
<body>
@php
    $user = auth()->user();
    $isActive = fn ($pattern) => request()->routeIs($pattern);
    // [route, label, short label, icon, active pattern]
    if ($user->isCustomer()) {
        $groups = [['key' => 'menu', 'label' => 'Menu', 'fixed' => true, 'items' => [
            ['portal.home', 'Home', 'Home', 'house', 'portal.home'],
            ['portal.book', 'Book Repair', 'Book', 'calendar-plus', 'portal.book*'],
            ['portal.repairs', 'My Repairs', 'My repairs', 'list-check', 'portal.repairs*'],
            ['portal.payments', 'Payments', 'Payments', 'credit-card', 'portal.payments*'],
            ['portal.warranty', 'Warranty', 'Warranty', 'shield-check', 'portal.warranty*'],
            ['feedbacks.index', 'Feedback', 'Feedback', 'chat-square-text', 'feedbacks.*'],
        ]]];
    } else {
        $sales = [
            ['transactions.index', 'Payment History', 'Payments', 'receipt', 'transactions.*'],
        ];
        if ($user->isOwner()) {
            $sales[] = ['reports.index', 'Sales Reports', 'Reports', 'bar-chart-line', 'reports.*'];
        }
        $groups = [
            ['key' => 'main', 'label' => '', 'fixed' => true, 'items' => [
                ['dashboard', 'Dashboard', 'Dashboard', 'grid', 'dashboard'],
                ['repairs.index', 'Repairs', 'Repairs', 'wrench', 'repairs.*'],
                ['customers.index', 'Customers', 'Customers', 'people', 'customers.*'],
                ['feedbacks.index', 'Feedback', 'Feedback', 'chat-square-text', 'feedbacks.*'],
            ]],
            ['key' => 'stock', 'label' => 'Stock', 'items' => [
                ['inventory.index', 'Inventory', 'Inventory', 'box-seam', 'inventory.*'],
                ['suppliers.index', 'Suppliers', 'Suppliers', 'truck', 'suppliers.*'],
            ]],
            ['key' => 'sales', 'label' => 'Sales', 'items' => $sales],
        ];
        if ($user->isOwner()) {
            $groups[] = ['key' => 'management', 'label' => 'Management', 'items' => [
                ['branches.index', 'Branches', 'Branches', 'shop', 'branches.*'],
                ['services.index', 'Services & Prices', 'Services', 'tag', 'services.*'],
                ['accounts.index', 'User Accounts', 'Accounts', 'person-gear', 'accounts.*'],
            ]];
        }
    }
    $allBranches = $user->isOwner() ? \App\Models\Branch::orderBy('name')->get() : collect();
@endphp
<div class="rt-shell" id="rtShell">
    <aside class="rt-sidebar">
        <nav aria-label="Main navigation" class="d-flex flex-column h-100">
            <div class="rt-sidebar-head">
                <button type="button" class="rt-burger" id="rtBurger" aria-label="Hide menu" aria-expanded="true" title="Hide menu"><i class="bi bi-list"></i></button>
                <a class="rt-brand" href="{{ $user->isCustomer() ? route('portal.home') : route('dashboard') }}" aria-label="RashTech home">
                    <img src="{{ asset('images/rashtech-logo.jpg') }}" alt="RashTech logo" class="rt-brand-logo">
                    <span class="rt-brand-text"><b>RashTech</b><small>Gadget Repair</small></span>
                </a>
            </div>
            <div class="rt-nav-body">
                @foreach ($groups as $g)
                    @php $hasActive = collect($g['items'])->contains(fn ($it) => $isActive($it[4])); @endphp
                    <div class="rt-group open" data-group="{{ $g['key'] }}" data-fixed="{{ ! empty($g['fixed']) ? 1 : 0 }}" data-has-active="{{ $hasActive ? 1 : 0 }}">
                        @if (! empty($g['fixed']))
                            @if ($g['label'] !== '')<div class="rt-nav-group">{{ $g['label'] }}</div>@endif
                        @else
                            <button type="button" class="rt-nav-group rt-group-toggle" aria-expanded="true">{{ $g['label'] }}<i class="bi bi-chevron-down"></i></button>
                        @endif
                        <div class="rt-nav">
                            @foreach ($g['items'] as [$route, $text, $short, $icon, $pattern])
                                <a href="{{ route($route) }}" class="{{ $isActive($pattern) ? 'active' : '' }}" @if ($isActive($pattern)) aria-current="page" @endif title="{{ $text }}"><i class="bi bi-{{ $icon }}"></i><span class="label">{{ $text }}</span><span class="short">{{ $short }}</span>@if (($sideBadge[$route] ?? 0) > 0)<span class="rt-nav-badge" aria-label="{{ $sideBadge[$route] }} need attention">{{ $sideBadge[$route] > 99 ? '99+' : $sideBadge[$route] }}</span>@endif</a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
                <div class="rt-copy">© 2024 RashTech<span class="rt-copy-full"> Gadget Repair.<br>All rights reserved.</span></div>
            </div>
        </nav>
    </aside>

    <div class="rt-main">
        <header class="rt-topbar">
            <div class="rt-topbar-in">
            <div class="rt-mobile-top" id="rtMobileTop">
                <button type="button" class="rt-burger" id="rtMobileBurger" aria-label="Show menu" aria-expanded="false"><i class="bi bi-list"></i></button>
                <span class="rt-branch-chip">{{ $user->isOwner() ? 'Owner Portal' : ($user->isEmployee() ? 'Employee Portal' : 'Customer Portal') }}</span>
                <div class="ms-auto dropdown">
                    <button class="dropdown-toggle rt-account rt-mobile-account" data-bs-toggle="dropdown" type="button" aria-haspopup="true" aria-label="Account menu for {{ $user->full_name }}">
                        <x-avatar :user="$user" :size="36" />
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:270px">
                    <div class="d-flex gap-2 align-items-center p-2 border-bottom mb-1"><x-avatar :user="$user" :size="36" /><div class="lh-sm"><b>{{ $user->full_name }}</b><div class="small text-muted">{{ $user->email }}</div></div></div>
                    <a class="dropdown-item rounded-2 py-2" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i><b>Profile</b><div class="small text-muted ms-4">Details, password, delete account</div></a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="dropdown-item rounded-2 py-2 fw-semibold rt-danger-btn" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                    </form>
                    </div>
                </div>
            </div>
                        <div class="rt-topbar-desktop">
            @if ($user->isOwner())
                <form method="POST" action="{{ route('branch.filter') }}" class="d-flex align-items-center gap-2">
                    @csrf
                    <span class="rt-when"><i class="bi bi-shop"></i> Branch</span>
                    <select name="branch_id" class="form-select rt-branch-select" data-autosubmit aria-label="Filter by branch">
                        <option value="">All branches</option>
                        @foreach ($allBranches as $b)
                            <option value="{{ $b->id }}" @selected(session('branch_filter') == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </form>
            @elseif ($user->isEmployee())
                <span class="rt-branch-chip"><i class="bi bi-shop"></i>{{ $user->branch?->name ?? 'No branch yet' }}</span>
            @else
                <span class="rt-branch-chip">Customer portal</span>
            @endif
            <div class="rt-topbar-right">
                <span class="rt-when rt-date"><i class="bi bi-calendar"></i> {{ now()->format('l, F j, Y') }}</span>
                <span class="rt-when"><i class="bi bi-clock"></i> <span id="rtClock">{{ now()->format('g:i A') }}</span></span>
                <span class="rt-topbar-sep" aria-hidden="true"></span>
                <div class="dropdown">
                    <button class="dropdown-toggle rt-account" data-bs-toggle="dropdown" type="button" aria-haspopup="true" aria-label="Account menu for {{ $user->full_name }}">
                        <x-avatar :user="$user" :size="38" />
                        <span class="d-none d-md-flex rt-username flex-column align-items-start lh-sm"><b>{{ $user->full_name }}</b><small class="text-muted">{{ ucfirst($user->role) }}</small></span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-2" style="min-width:270px">
                    <div class="d-flex gap-2 align-items-center p-2 border-bottom mb-1"><x-avatar :user="$user" :size="36" /><div class="lh-sm"><b>{{ $user->full_name }}</b><div class="small text-muted">{{ $user->email }}</div></div></div>
                    <a class="dropdown-item rounded-2 py-2" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i><b>Profile</b><div class="small text-muted ms-4">Details, password, delete account</div></a>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="dropdown-item rounded-2 py-2 fw-semibold rt-danger-btn" type="submit"><i class="bi bi-box-arrow-right me-2"></i>Log out</button>
                    </form>
                    </div>
                </div>
            </div>
            </div>
            </div>
        </header>

        <main class="rt-content">
            @if (session('notice'))
                <div class="rt-alert rt-alert-info" role="status"><i class="bi bi-info-circle me-1"></i>{{ session('notice') }}</div>
            @endif
            @if ($errors->any() && ! View::hasSection('own-errors'))
                <div class="rt-alert rt-alert-error" role="alert">{{ $errors->first() }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

@if (session('ok'))
    <div class="rt-toast" role="status"><i class="bi bi-check-lg"></i>{{ session('ok') }}</div>
@endif
<div id="rtLoading" class="rt-loading" hidden aria-hidden="true"><div class="rt-spinner" role="status" aria-label="Loading"></div></div>

@if ($errors->any())<script type="application/json" id="rtErrors">@json($errors->getBag('default')->getMessages())</script>@endif
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/rashtech.js') }}"></script>
@stack('scripts')
</body>
</html>
