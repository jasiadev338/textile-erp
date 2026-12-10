@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    $u = auth()->user();
    $statusMeta = [
        'draft' => ['Draft', 'bi-pencil-square', '#64748b'], 'submitted' => ['Awaiting approval', 'bi-hourglass-split', '#0891b2'],
        'approved' => ['Approved', 'bi-patch-check', '#4f46e5'], 'partially_received' => ['Partly received', 'bi-box-arrow-in-down', '#f59e0b'],
        'received' => ['Received', 'bi-check2-all', '#10b981'], 'rejected' => ['Rejected', 'bi-x-octagon', '#ef4444'],
    ];
@endphp

{{-- hero --}}
<div class="hero reveal mb-4" style="--i:0">
    <i class="bi bi-diagram-3-fill hero-icon"></i>
    <h2>{{ $greeting }}, {{ explode(' ', trim($u->name))[0] }} <span style="display:inline-block;animation:wiggle 2.4s ease-in-out infinite;transform-origin:70% 70%">👋</span></h2>
    <p>
        @if($kpis['pending_approvals'])
            You have <strong>{{ $kpis['pending_approvals'] }}</strong> {{ \Illuminate\Support\Str::plural('document', $kpis['pending_approvals']) }} waiting for your approval.
        @else
            Everything is up to date. Here is how your mill is doing.
        @endif
    </p>
    <span class="live" id="live-pill"><i></i><span id="live-text">{{ config('erp.realtime.url') ? 'Live updates on' : 'Dashboard' }} · {{ now()->format('d M Y') }}</span></span>
</div>

{{-- KPI cards --}}
<div class="row g-3 mb-4">
    @php
        $cards = [
            ['Products', $kpis['products'], 0, 'bi-box-seam', 'kpi-indigo', 'Active in catalogue', $u->hasPermission('masterdata.view') ? route('masters.index', 'products') : null],
            ['Suppliers', $kpis['suppliers'], 0, 'bi-truck', 'kpi-cyan', 'Registered vendors', $u->hasPermission('masterdata.view') ? route('masters.index', 'suppliers') : null],
            ['Open purchase orders', $kpis['open_pos'], 0, 'bi-cart-check', 'kpi-amber', 'Submitted or receiving', $u->hasPermission('purchase.view') ? route('purchase-orders.index') : null],
            ['Awaiting your approval', $kpis['pending_approvals'], 0, 'bi-patch-check', 'kpi-rose' . ($kpis['pending_approvals'] ? ' kpi-alert' : ''), $kpis['pending_approvals'] ? 'Action needed' : 'All clear', $u->hasPermission('approvals.view') ? route('approvals.inbox') : null],
            ['Stock value', $kpis['stock_value'], 2, 'bi-currency-exchange', 'kpi-green', 'At weighted-average cost', $u->hasPermission('inventory.view') ? route('inventory.balances') : null],
        ];
    @endphp
    @foreach($cards as $n => [$label, $value, $dec, $icon, $class, $hint, $href])
        <div class="col-6 col-xl reveal" style="--i:{{ $n + 1 }}">
            <a @if($href) href="{{ $href }}" @endif class="kpi-card {{ $class }}">
                <div class="ico"><i class="bi {{ $icon }}"></i></div>
                <div class="label">{{ $label }}</div>
                <div class="value" data-count="{{ $value }}" data-decimals="{{ $dec }}">{{ number_format($value, $dec) }}</div>
                <div class="hint">{{ $hint }}</div>
            </a>
        </div>
    @endforeach
</div>

{{-- quick actions --}}
<div class="card reveal mb-4" style="--i:6"><div class="card-body d-flex flex-wrap align-items-center gap-3">
    <strong class="me-1"><i class="bi bi-lightning-charge-fill text-warning me-1"></i>Quick actions</strong>
    <div class="quick">
        @if($u->hasPermission('purchase.create'))
            <a href="{{ route('purchase-orders.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New purchase order</a>
            <a href="{{ route('requisitions.create') }}" class="btn btn-outline-primary"><i class="bi bi-journal-plus me-1"></i>New requisition</a>
        @endif
        @if($u->hasPermission('purchase.receive'))
            <a href="{{ route('purchase-orders.index', ['status' => 'approved']) }}" class="btn btn-success"><i class="bi bi-box-arrow-in-down me-1"></i>Receive goods</a>
        @endif
        @if($u->hasPermission('inventory.issue'))
            <a href="{{ route('inventory.issues.create') }}" class="btn btn-warning"><i class="bi bi-box-arrow-right me-1"></i>Issue material</a>
        @endif
        @if($u->hasPermission('inventory.transfer'))
            <a href="{{ route('inventory.transfers.create') }}" class="btn btn-outline-primary"><i class="bi bi-arrow-left-right me-1"></i>Transfer stock</a>
        @endif
        @if($u->hasPermission('inventory.adjust'))
            <a href="{{ route('inventory.adjustments.create') }}" class="btn btn-outline-secondary"><i class="bi bi-sliders me-1"></i>Stock count</a>
        @endif
        @if($u->hasPermission('approvals.view'))
            <a href="{{ route('approvals.inbox') }}" class="btn btn-danger"><i class="bi bi-patch-check me-1"></i>Approvals @if($kpis['pending_approvals'])<span class="badge bg-white text-danger ms-1">{{ $kpis['pending_approvals'] }}</span>@endif</a>
        @endif
    </div>
</div></div>

{{-- charts --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8 reveal" style="--i:7"><div class="card h-100">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span><i class="bi bi-graph-up-arrow text-primary me-2"></i>Stock value moved per day <span class="text-muted fw-normal small">(last 14 days, excl. transfers)</span></span>
            <span class="legend-inline"><span><i style="background:var(--series-1)"></i>Received</span><span><i style="background:var(--series-2)"></i>Issued</span></span>
        </div>
        <div class="card-body"><div class="chart-box"><canvas id="trendChart" role="img" aria-label="Line chart of stock value received and issued per day over the last 14 days"></canvas></div></div>
    </div></div>
    <div class="col-lg-4 reveal" style="--i:8"><div class="card h-100">
        <div class="card-header"><i class="bi bi-building me-2 text-primary"></i>Stock value by warehouse</div>
        <div class="card-body">
            @if($warehouseChart->isEmpty())
                <div class="empty-state"><i class="bi bi-inboxes"></i>No stock yet.<br><span class="small">Receive goods against a purchase order to see it here.</span></div>
            @else
                <div class="chart-box"><canvas id="whChart" role="img" aria-label="Bar chart of stock value by warehouse"></canvas></div>
            @endif
        </div>
    </div></div>
</div>

{{-- more charts --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4 reveal" style="--i:9"><div class="card h-100">
        <div class="card-header"><i class="bi bi-bar-chart-line me-2 text-primary"></i>Purchases per month <span class="text-muted fw-normal small">(approved orders)</span></div>
        <div class="card-body">
            @if(array_sum($monthly['values']) <= 0)
                <div class="empty-state"><i class="bi bi-bar-chart"></i>No approved purchases in the last 6 months.</div>
            @else
                <div class="chart-box" style="height:250px"><canvas id="monthChart" role="img" aria-label="Bar chart of approved purchase value for each of the last six months"></canvas></div>
            @endif
        </div>
    </div></div>
    <div class="col-lg-4 reveal" style="--i:10"><div class="card h-100">
        <div class="card-header"><i class="bi bi-trophy me-2 text-primary"></i>Top suppliers <span class="text-muted fw-normal small">(by purchase value)</span></div>
        <div class="card-body">
            @if($topSuppliers->isEmpty())
                <div class="empty-state"><i class="bi bi-truck"></i>No approved purchases yet.</div>
            @else
                <div class="chart-box" style="height:250px"><canvas id="supplierChart" role="img" aria-label="Bar chart of the top suppliers by purchase value"></canvas></div>
            @endif
        </div>
    </div></div>
    <div class="col-lg-4 reveal" style="--i:11"><div class="card h-100">
        <div class="card-header"><i class="bi bi-pie-chart me-2 text-primary"></i>Stock value by product type</div>
        <div class="card-body">
            @if($typeChart->isEmpty())
                <div class="empty-state"><i class="bi bi-pie-chart"></i>No stock on hand yet.</div>
            @else
                <div class="chart-box" style="height:180px">
                    <canvas id="typeChart" role="img" aria-label="Doughnut chart of stock value by product type"></canvas>
                    <div class="donut-center"><strong>{{ number_format($typeChart->sum('value'), 0) }}</strong><span>total value</span></div>
                </div>
                <div class="legend-list mt-3" id="typeLegend"></div>
            @endif
        </div>
    </div></div>
</div>

{{-- lists --}}
<div class="row g-3 mb-4">
    <div class="col-lg-4 reveal" style="--i:9"><div class="card h-100">
        <div class="card-header"><i class="bi bi-cart-check me-2 text-primary"></i>Purchase orders by status</div>
        <div class="card-body d-grid gap-2">
            <div class="gauge" id="gauge" data-pct="{{ $fulfilment['pct'] }}" role="img" aria-label="{{ $fulfilment['pct'] }} percent of approved order lines fully received">
                <svg viewBox="0 0 140 140" width="132" height="132">
                    <defs><linearGradient id="gaugeGrad" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#4f46e5"/><stop offset="1" stop-color="#06b6d4"/></linearGradient></defs>
                    <circle cx="70" cy="70" r="54" fill="none" stroke="#eef1f8" stroke-width="14"/>
                    <circle id="gaugeArc" cx="70" cy="70" r="54" fill="none" stroke="url(#gaugeGrad)" stroke-width="14" stroke-linecap="round"
                            stroke-dasharray="339.292" stroke-dashoffset="339.292" transform="rotate(-90 70 70)"/>
                </svg>
                <div class="gauge-text"><strong id="gaugeNum">0</strong><small>% received</small></div>
                <div class="gauge-caption">{{ $fulfilment['done'] }} of {{ $fulfilment['lines'] }} order lines fully received</div>
            </div>
            @foreach($statusMeta as $key => [$text, $icon, $color])
                @if(($poStatus[$key] ?? 0) > 0)
                    <a class="status-chip" href="{{ route('purchase-orders.index', ['status' => $key]) }}">
                        <span><i class="bi {{ $icon }} me-2" style="color:{{ $color }}"></i>{{ $text }}</span>
                        <span class="count">{{ $poStatus[$key] }}</span>
                    </a>
                @endif
            @endforeach
            @if($poStatus->isEmpty())<div class="empty-state"><i class="bi bi-receipt"></i>No purchase orders yet.</div>@endif
        </div>
    </div></div>

    <div class="col-lg-4 reveal" style="--i:10"><div class="card h-100">
        <div class="card-header"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Low stock</div>
        <div class="card-body">
            @forelse($lowStock as $row)
                @php
                    $reorder = (float) $row['product']->reorder_level;
                    $pct = $reorder > 0 ? min(100, round($row['qty'] / $reorder * 100)) : 0;
                @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small">
                        <span class="fw-semibold">{{ $row['product']->name }}</span>
                        <span class="text-muted">{{ rtrim(rtrim(number_format($row['qty'], 3), '0'), '.') }} / {{ (float) $row['product']->reorder_level }}</span>
                    </div>
                    <div class="meter mt-1"><span style="width:{{ max($pct, 3) }}%; background: {{ $pct < 34 ? 'linear-gradient(90deg,#ef4444,#f97316)' : 'linear-gradient(90deg,#f59e0b,#fbbf24)' }}"></span></div>
                </div>
            @empty
                <div class="empty-state"><i class="bi bi-emoji-smile"></i>Nothing below reorder level.</div>
            @endforelse
        </div>
    </div></div>

    <div class="col-lg-4 reveal" style="--i:11"><div class="card h-100">
        <div class="card-header d-flex justify-content-between"><span><i class="bi bi-clock-history me-2 text-primary"></i>Latest purchase orders</span></div>
        <div class="list-group list-group-flush">
            @forelse($recentOrders as $o)
                <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center" href="{{ route('purchase-orders.show', $o) }}">
                    <span><strong>{{ $o->document_number }}</strong><br><span class="small text-muted">{{ $o->supplier->supplier_name }}</span></span>
                    <span class="text-end">@include('partials.status', ['status' => $o->status])<br><span class="small text-muted">{{ number_format($o->total_amount, 2) }}</span></span>
                </a>
            @empty
                <div class="empty-state"><i class="bi bi-receipt"></i>No orders yet.</div>
            @endforelse
        </div>
    </div></div>
</div>

<div class="card reveal" style="--i:12">
    <div class="card-header"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Recent stock movements</div>
    <div class="table-responsive"><table class="table table-hover align-middle mb-0">
        <thead><tr><th>Date</th><th>Type</th><th>Product</th><th>Warehouse</th><th class="num">In</th><th class="num">Out</th></tr></thead>
        <tbody>
        @forelse($recent as $m)
            @php
                $isIn = (float) $m->quantity_in > 0;
            @endphp
            <tr>
                <td>{{ $m->transaction_date->format('d M') }}</td>
                <td><span class="move-icon {{ $isIn ? 'move-in' : 'move-out' }}"><i class="bi {{ $isIn ? 'bi-arrow-down-short' : 'bi-arrow-up-short' }}"></i></span> <span class="ms-1 small">{{ str_replace('_', ' ', $m->transaction_type) }}</span></td>
                <td>{{ $m->product->name }}</td><td>{{ $m->warehouse->name }}</td>
                <td class="num">{{ $isIn ? (float) $m->quantity_in : '' }}</td><td class="num">{{ ! $isIn ? (float) $m->quantity_out : '' }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty-state"><i class="bi bi-inbox"></i>No stock movements yet.</div></td></tr>
        @endforelse
        </tbody></table></div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
(function () {
    const css = n => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
    const S1 = css('--series-1') || '#257de0', S2 = css('--series-2') || '#f47230', S3 = css('--series-3') || '#00b894', S4 = '#f2a600', OTHER = '#94a3b8';
    const trend = @json($trend), wh = @json($warehouseChart), monthly = @json($monthly),
          suppliers = @json($topSuppliers), types = @json($typeChart);
    const money = v => Number(v).toLocaleString(undefined, { maximumFractionDigits: 0 });
    const compact = v => Math.abs(v) >= 1e6 ? (v / 1e6).toFixed(1) + 'M' : Math.abs(v) >= 1e3 ? (v / 1e3).toFixed(0) + 'k' : v;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    Chart.defaults.color = '#64748b';
    if (reduce) Chart.defaults.animation = false;

    // build each chart only when it scrolls into view, so its animation is actually seen
    const whenVisible = (el, fn) => {
        if (!el) return;
        if (!('IntersectionObserver' in window)) return fn();
        const io = new IntersectionObserver(es => { if (es[0].isIntersecting) { io.disconnect(); fn(); } }, { threshold: .25 });
        io.observe(el);
    };

    const tip = (fmt) => ({ backgroundColor: '#0f172a', padding: 10, cornerRadius: 8, titleFont: { weight: '600' }, callbacks: { label: fmt } });
    const grid = { color: 'rgba(100,116,139,.12)' };
    const stagger = (ms) => ({ delay: c => (c.type === 'data' && c.mode === 'default') ? c.dataIndex * ms : 0, duration: 900, easing: 'easeOutQuart' });
    const area = (ctx, hex) => { const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, ctx.chart.height); g.addColorStop(0, hex + '38'); g.addColorStop(1, hex + '00'); return g; };
    const lineSet = (label, data, hex) => ({ label, data, borderColor: hex, backgroundColor: c => area(c, hex), fill: true, borderWidth: 2, tension: .38,
        pointRadius: 0, pointHoverRadius: 6, pointHoverBackgroundColor: hex, pointHoverBorderColor: '#fff', pointHoverBorderWidth: 2 });

    // 1. received vs issued per day
    const t = document.getElementById('trendChart');
    whenVisible(t, () => new Chart(t, {
        type: 'line', data: { labels: trend.labels, datasets: [lineSet('Received', trend.in, S1), lineSet('Issued', trend.out, S2)] },
        options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, animation: { duration: 1600, easing: 'easeOutQuart' },
            plugins: { legend: { display: false }, tooltip: tip(c => ' ' + c.dataset.label + ': ' + money(c.parsed.y)) },
            scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 7 } }, y: { beginAtZero: true, grid, ticks: { callback: compact } } } }
    }));

    // 2. stock value by warehouse (horizontal bars grow in one after another)
    const w = document.getElementById('whChart');
    whenVisible(w, () => new Chart(w, {
        type: 'bar', data: { labels: wh.map(r => r.name), datasets: [{ label: 'Stock value', data: wh.map(r => r.value), backgroundColor: S1, borderRadius: 6, borderSkipped: false, maxBarThickness: 22, hoverBackgroundColor: '#1b64be' }] },
        options: { indexAxis: 'y', maintainAspectRatio: false, animation: stagger(120),
            plugins: { legend: { display: false }, tooltip: tip(c => ' Value: ' + money(c.parsed.x)) },
            scales: { x: { beginAtZero: true, grid, ticks: { callback: compact } }, y: { grid: { display: false } } } }
    }));

    // 3. purchases per month (columns rise left to right)
    const m = document.getElementById('monthChart');
    whenVisible(m, () => new Chart(m, {
        type: 'bar', data: { labels: monthly.labels, datasets: [{ label: 'Purchases', data: monthly.values, backgroundColor: S1, borderRadius: { topLeft: 6, topRight: 6 }, borderSkipped: false, maxBarThickness: 36, hoverBackgroundColor: '#1b64be' }] },
        options: { maintainAspectRatio: false, animation: stagger(110),
            plugins: { legend: { display: false }, tooltip: tip(c => ' Purchases: ' + money(c.parsed.y)) },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid, ticks: { callback: compact } } } }
    }));

    // 4. top suppliers
    const sp = document.getElementById('supplierChart');
    whenVisible(sp, () => new Chart(sp, {
        type: 'bar', data: { labels: suppliers.map(r => r.name), datasets: [{ label: 'Purchase value', data: suppliers.map(r => r.value), backgroundColor: S1, borderRadius: 6, borderSkipped: false, maxBarThickness: 24, hoverBackgroundColor: '#1b64be' }] },
        options: { indexAxis: 'y', maintainAspectRatio: false, animation: stagger(130),
            plugins: { legend: { display: false }, tooltip: tip(c => ' Value: ' + money(c.parsed.x)) },
            scales: { x: { beginAtZero: true, grid, ticks: { callback: compact } }, y: { grid: { display: false }, ticks: { callback: function (v) { const l = this.getLabelForValue(v); return l.length > 16 ? l.slice(0, 15) + '…' : l; } } } } }
    }));

    // 5. stock value by product type (doughnut sweeps in; legend shows the exact numbers)
    const d = document.getElementById('typeChart');
    if (d) {
        const colors = types.map((r, i) => r.name === 'Other' ? OTHER : [S1, S2, S3, S4][i]);
        const total = types.reduce((a, r) => a + r.value, 0) || 1;
        const legend = document.getElementById('typeLegend');
        legend.innerHTML = types.map((r, i) => `<div class="legend-row" data-i="${i}"><span><i style="background:${colors[i]}"></i>${r.name}</span><span><strong>${money(r.value)}</strong> <small>${Math.round(r.value / total * 100)}%</small></span></div>`).join('');
        whenVisible(d, () => {
            const chart = new Chart(d, {
                type: 'doughnut', data: { labels: types.map(r => r.name), datasets: [{ data: types.map(r => r.value), backgroundColor: colors, borderColor: '#fff', borderWidth: 3, hoverOffset: 8 }] },
                options: { maintainAspectRatio: false, cutout: '68%', animation: { animateRotate: true, animateScale: true, duration: 1500, easing: 'easeOutQuart' },
                    plugins: { legend: { display: false }, tooltip: tip(c => ' ' + c.label + ': ' + money(c.parsed) + ' (' + Math.round(c.parsed / total * 100) + '%)') } }
            });
            legend.querySelectorAll('.legend-row').forEach(row => {
                const i = +row.dataset.i;
                row.addEventListener('mouseenter', () => { chart.setActiveElements([{ datasetIndex: 0, index: i }]); chart.tooltip.setActiveElements([{ datasetIndex: 0, index: i }], { x: 0, y: 0 }); chart.update(); });
                row.addEventListener('mouseleave', () => { chart.setActiveElements([]); chart.tooltip.setActiveElements([], { x: 0, y: 0 }); chart.update(); });
            });
        });
    }

    // 6. fulfilment ring gauge (SVG arc draws itself, number counts up)
    const g = document.getElementById('gauge');
    whenVisible(g, () => {
        const pct = +g.dataset.pct, arc = document.getElementById('gaugeArc'), num = document.getElementById('gaugeNum'), C = 339.292;
        requestAnimationFrame(() => { arc.style.transition = reduce ? 'none' : 'stroke-dashoffset 1.6s cubic-bezier(.22,1,.36,1)'; arc.style.strokeDashoffset = C * (1 - pct / 100); });
        if (reduce) { num.textContent = pct; return; }
        const t0 = performance.now();
        (function step(now) { const p = Math.min((now - t0) / 1600, 1); num.textContent = Math.round(pct * (1 - Math.pow(1 - p, 4))); if (p < 1) requestAnimationFrame(step); })(t0);
    });

    // flash the live pill when the Node service pushes an event
    document.addEventListener('erp:event', () => {
        const pill = document.getElementById('live-pill'), txt = document.getElementById('live-text');
        if (!pill) return;
        txt.textContent = 'Update received · refreshing…';
        pill.classList.add('flash');
        setTimeout(() => location.reload(), 1500);
    });
})();
</script>
@endpush
