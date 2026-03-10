@props([
    'name',
    'size' => 'w-10 h-10',
    'textSize' => 'text-sm',
])
@php
    $words = preg_split('/\s+/', trim($name));
    $initials = strtoupper(
        count($words) >= 2
        ? $words[0][0] . $words[1][0]
        : substr($words[0], 0, 2)
    );

    $colors = [
        'bg-red-500',
        'bg-orange-500',
        'bg-amber-500',
        'bg-yellow-500',
        'bg-lime-600',
        'bg-green-600',
        'bg-teal-500',
        'bg-cyan-600',
        'bg-blue-500',
        'bg-indigo-500',
        'bg-violet-500',
        'bg-purple-600',
        'bg-pink-500',
        'bg-rose-500',
    ];

    $bg = $colors[crc32($name) % count($colors)];
@endphp

<div {{ $attributes->merge(['class' => "$size $bg rounded-full flex items-center justify-center text-white $textSize font-bold flex-shrink-0 select-none"]) }}>
    {{ $initials }}
</div>
