@php
    $rvColor = [
        'success' => '#22C55E', 'pending_payment' => '#F59E0B', 'paid' => '#60A5FA', 'processing' => '#60A5FA',
    ][$tx->status] ?? '#EF4444';
@endphp
<span style="display:inline-block;white-space:nowrap;font-size:0.72rem;font-weight:700;padding:0.2rem 0.6rem;border-radius:999px;color:{{ $rvColor }};border:1px solid {{ $rvColor }};">{{ $tx->statusLabel() }}</span>