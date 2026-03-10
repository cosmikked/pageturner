@props(['status' => ''])

@php
    $classes = match (strtoupper($status)) {
        'PENDING' => 'badge-info',
        'SHIPPED' => 'badge-info',
        'DELIVERED' => 'badge-success',
        'COMPLETED' => 'badge-success',
        'CANCELLED' => 'badge-error',
        default => 'badge-neutral',
    };
@endphp

<span class="badge badge-sm {{ $classes }}">{{ strtoupper($status) }}</span>