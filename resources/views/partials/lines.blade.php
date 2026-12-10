{{--
  Dynamic line-item grid.
  $cols      : [[field, label, type]] type = product|unit|batch|number|text
  $rows      : initial rows (old input or existing lines)
  $products, $units : lookups
  $warehouseField : id of the warehouse <select> that batches are loaded for (batch columns only)
--}}
@php($gid = 'g' . substr(md5(uniqid('', true)), 0, 8))
<div class="table-responsive">
    <table class="table table-sm align-middle" id="{{ $gid }}">
        <thead><tr>@foreach($cols as $c)<th>{{ $c[1] }}</th>@endforeach<th style="width:40px"></th></tr></thead>
        <tbody></tbody>
    </table>
</div>
<button type="button" class="btn btn-sm btn-outline-primary" id="{{ $gid }}_add"><i class="bi bi-plus-lg"></i> Add line</button>

@push('scripts')
<script>
(function () {
    const cols = @json($cols), products = @json($products), units = @json($units),
          name = @json($name ?? 'items'), whId = @json($warehouseField ?? null),
          batchUrl = @json(route('inventory.batch-options')),
          tbody = document.querySelector('#{{ $gid }} tbody');
    let idx = 0;

    const sel = (n, opts, val, label) => {
        const s = document.createElement('select'); s.className = 'form-select form-select-sm'; s.required = true;
        s.innerHTML = '<option value="">—</option>';
        opts.forEach(o => { const op = document.createElement('option'); op.value = o.id; op.textContent = label(o);
            if (String(o.id) === String(val)) op.selected = true; s.appendChild(op); });
        return s;
    };

    function addRow(v = {}) {
        const i = idx++, tr = document.createElement('tr'), inputs = {};
        cols.forEach(([f, , type]) => {
            const td = document.createElement('td'); let el;
            if (type === 'product') el = sel(f, products, v[f], p => p.sku + ' — ' + p.name);
            else if (type === 'unit') el = sel(f, units, v[f], u => u.abbreviation);
            else if (type === 'batch') { el = document.createElement('select'); el.className = 'form-select form-select-sm'; el.required = true;
                el.innerHTML = '<option value="">choose product & warehouse</option>'; el.dataset.initial = v[f] || ''; }
            else { el = document.createElement('input'); el.className = 'form-control form-control-sm' + (type === 'number' ? ' num' : '');
                el.type = type === 'number' ? 'number' : 'text'; if (type === 'number') { el.step = 'any'; el.min = 0; }
                el.value = v[f] ?? ''; if (f === 'quantity' || f === 'unit_price' || f === 'counted_quantity') el.required = true; }
            el.name = `${name}[${i}][${f}]`; inputs[f] = el; td.appendChild(el); tr.appendChild(td);
        });

        const td = document.createElement('td');
        td.innerHTML = '<button type="button" class="btn btn-sm btn-link text-danger p-0"><i class="bi bi-x-lg"></i></button>';
        td.firstChild.onclick = () => tr.remove(); tr.appendChild(td); tbody.appendChild(tr);

        const loadBatches = async () => {
            if (!inputs.batch_id) return;
            const wh = document.getElementById(whId)?.value, pid = inputs.product_id?.value;
            if (!wh || !pid) return;
            const res = await fetch(`${batchUrl}?product_id=${pid}&warehouse_id=${wh}`, { headers: { Accept: 'application/json' } });
            const data = await res.json(), keep = inputs.batch_id.dataset.initial || inputs.batch_id.value;
            inputs.batch_id.innerHTML = '<option value="">— batch —</option>';
            data.forEach(b => { const o = document.createElement('option'); o.value = b.batch_id;
                o.textContent = `${b.batch} (avail ${b.available})${b.status !== 'available' ? ' · ' + b.status : ''}`;
                if (String(b.batch_id) === String(keep)) o.selected = true; inputs.batch_id.appendChild(o); });
        };

        inputs.product_id?.addEventListener('change', () => {
            const p = products.find(x => String(x.id) === inputs.product_id.value);
            if (p && inputs.unit_id && !inputs.unit_id.value) inputs.unit_id.value = p.unit_id;
            if (p && inputs.unit_price && !inputs.unit_price.value && p.standard_cost) inputs.unit_price.value = p.standard_cost;
            loadBatches();
        });
        if (whId) document.getElementById(whId)?.addEventListener('change', loadBatches);
        if (v.product_id) loadBatches();
    }

    document.getElementById('{{ $gid }}_add').onclick = () => addRow();
    const initial = @json(array_values($rows ?? []));
    (initial.length ? initial : [{}]).forEach(addRow);
})();
</script>
@endpush
