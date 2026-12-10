@php
    $u = auth()->user();
    // cheap per-user cache so the sidebar badge doesn't scan approvals on every page view
    $pendingApprovals = $u->hasPermission('approvals.view')
        ? cache()->remember('approvals.count.' . $u->id, 30, fn () => app(\App\Services\ApprovalService::class)->inbox($u)->count())
        : 0;
    $initials = collect(explode(' ', trim($u->name)))->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    $link = fn (string $route, string $icon, string $label, bool $active, $params = [], $badge = null) =>
        '<a href="' . e(route($route, $params)) . '" class="nav-link-erp' . ($active ? ' active' : '') . '"><i class="bi ' . $icon . '"></i><span>' . e($label) . '</span>'
        . ($badge ? '<span class="pill">' . (int) $badge . '</span>' : '') . '</a>';
    $masterIcons = ['products' => 'bi-box-seam', 'suppliers' => 'bi-truck', 'customers' => 'bi-people', 'categories' => 'bi-tags',
                    'units' => 'bi-rulers', 'colors' => 'bi-palette', 'sizes' => 'bi-aspect-ratio', 'warehouses' => 'bi-building'];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Weavora') · Weavora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/erp.css') }}" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <nav class="sidebar" id="sidebar">
        <a href="{{ route('dashboard') }}" class="brand">
            <span class="logo"><i class="bi bi-grid-3x3-gap-fill"></i></span>
            <span>Weavora<small>Mill management</small></span>
        </a>

        {!! $link('dashboard', 'bi-speedometer2', 'Dashboard', request()->routeIs('dashboard')) !!}
        @if($u->hasPermission('approvals.view'))
            {!! $link('approvals.inbox', 'bi-patch-check', 'Approvals', request()->routeIs('approvals.*'), [], $pendingApprovals) !!}
        @endif

        @if($u->hasPermission('purchase.view'))
            <div class="group">Procurement</div>
            {!! $link('requisitions.index', 'bi-journal-text', 'Purchase requisitions', request()->routeIs('requisitions.*')) !!}
            {!! $link('purchase-orders.index', 'bi-cart-check', 'Purchase orders', request()->routeIs('purchase-orders.*')) !!}
        @endif

        @if($u->hasPermission('inventory.view'))
            <div class="group">Inventory</div>
            {!! $link('inventory.balances', 'bi-boxes', 'Stock balances', request()->routeIs('inventory.balances')) !!}
            {!! $link('inventory.ledger', 'bi-list-columns-reverse', 'Stock ledger', request()->routeIs('inventory.ledger')) !!}
            {!! $link('inventory.transfers', 'bi-arrow-left-right', 'Transfers', request()->routeIs('inventory.transfers*')) !!}
            {!! $link('inventory.adjustments', 'bi-sliders', 'Adjustments', request()->routeIs('inventory.adjustments*')) !!}
            @if($u->hasPermission('inventory.issue'))
                {!! $link('inventory.issues.create', 'bi-box-arrow-right', 'Issue material', request()->routeIs('inventory.issues.*')) !!}
            @endif
        @endif

        @if($u->hasPermission('masterdata.view'))
            <div class="group">Master data</div>
            @foreach($masterIcons as $m => $icon)
                {!! $link('masters.index', $icon, config("masters.$m.title"), request()->route('entity') === $m, $m) !!}
            @endforeach
        @endif

        @if($u->hasPermission('administration.view') || $u->hasPermission('administration.manage') || $u->hasPermission('audit.view'))
            <div class="group">Administration</div>
            @if($u->hasPermission('administration.view') || $u->hasPermission('administration.manage'))
                {!! $link('masters.index', 'bi-buildings', 'Factories', request()->route('entity') === 'factories', 'factories') !!}
                {!! $link('masters.index', 'bi-diagram-3', 'Departments', request()->route('entity') === 'departments', 'departments') !!}
            @endif
            @if($u->hasPermission('administration.manage'))
                {!! $link('admin.users', 'bi-person-gear', 'Users', request()->routeIs('admin.users*')) !!}
                {!! $link('admin.roles', 'bi-shield-lock', 'Roles & permissions', request()->routeIs('admin.roles*')) !!}
            @endif
            @if($u->hasPermission('audit.view'))
                {!! $link('admin.audit', 'bi-clock-history', 'Audit trail', request()->routeIs('admin.audit')) !!}
            @endif
        @endif
        <div style="height:2rem"></div>
    </nav>

    <div class="flex-grow-1" style="min-width:0">
        <header class="topbar">
            <button class="btn btn-outline-secondary btn-sm menu-toggle" id="menu-toggle" type="button" aria-label="Menu"><i class="bi bi-list"></i></button>
            <h1>@yield('title')</h1>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="clock"><i class="bi bi-clock"></i><span id="clock-text"></span></span>
                @if($u->hasPermission('approvals.view'))
                    <a href="{{ route('approvals.inbox') }}" class="bell {{ $pendingApprovals ? 'has-items' : '' }}" title="{{ $pendingApprovals }} awaiting your approval">
                        <i class="bi bi-bell"></i>@if($pendingApprovals)<span class="dot"></span>@endif
                    </a>
                @endif
                <div class="d-flex align-items-center gap-2">
                    <span class="avatar" title="{{ $u->name }}">{{ $initials }}</span>
                    <span class="d-none d-md-block lh-sm"><strong class="small d-block">{{ $u->name }}</strong><span class="text-muted" style="font-size:.72rem">{{ $u->is_super_admin ? 'Super admin' : ($u->roles->first()->name ?? 'User') }}</span></span>
                </div>
                <form method="post" action="{{ route('logout') }}" data-no-lock>
                    @csrf
                    <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Sign out</button>
                </form>
            </div>
        </header>

        <main class="content">
            @if(session('success'))<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
            @if(session('error'))<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}<button class="btn-close" data-bs-dismiss="alert"></button></div>@endif
            @if($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toasts"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/erp.js') }}"></script>

@if(config('erp.realtime.url') && $u->company_id)
    {{-- Live updates from the Node.js service. The token is an HMAC the Node service can verify. --}}
    <script src="https://cdn.jsdelivr.net/npm/socket.io-client@4.7.5/dist/socket.io.min.js"></script>
    <script>
        const socket = io(@json(config('erp.realtime.url')), {
            auth: { company_id: {{ $u->company_id }}, user_id: {{ $u->id }},
                    token: @json(hash_hmac('sha256', $u->company_id.':'.$u->id, (string) config('erp.realtime.secret'))) }
        });
        const labels = { 'stock.moved': 'Stock updated', 'purchase.received': 'Goods received',
                         'approval.requested': 'New approval request', 'approval.completed': 'Approval completed' };
        Object.keys(labels).forEach(ev => socket.on(ev, data => {
            document.dispatchEvent(new CustomEvent('erp:event', { detail: { event: ev, data } }));
            const el = document.createElement('div');
            el.className = 'toast align-items-center text-bg-dark border-0';
            el.innerHTML = '<div class="d-flex"><div class="toast-body"></div><button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
            el.querySelector('.toast-body').textContent = labels[ev] + (data.po ? ': ' + data.po : '');
            document.getElementById('toasts').appendChild(el);
            new bootstrap.Toast(el, { delay: 5000 }).show();
        }));
    </script>
@endif
@stack('scripts')
</body>
</html>
