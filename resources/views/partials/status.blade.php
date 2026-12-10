@php
    $map = [
        'draft' => 'secondary', 'submitted' => 'info', 'pending' => 'info', 'approved' => 'primary',
        'partially_received' => 'warning', 'received' => 'success', 'posted' => 'success', 'closed' => 'dark',
        'rejected' => 'danger', 'returned' => 'warning', 'cancelled' => 'dark', 'active' => 'success',
        'inactive' => 'secondary', 'blacklisted' => 'danger', 'available' => 'success', 'quarantine' => 'warning',
    ];
@endphp
<span class="badge text-bg-{{ $map[$status] ?? 'secondary' }}">{{ str_replace('_', ' ', $status) }}</span>
