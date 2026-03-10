@props([
    'status'      => '',
    'description' => '',
    'count'       => 0,
    'accentBg'    => 'bg-warning',
    'countColor'  => 'text-warning',
])

<div class="bg-base-100 border border-base-300 flex overflow-hidden">
    {{-- Colored left accent strip --}}
    <div class="w-1 {{ $accentBg }} flex-shrink-0"></div>

    <div class="flex-1 p-5 flex items-center justify-between gap-4">
        <div>
            <p class="text-xs font-semibold text-base-content/50 uppercase tracking-wide">{{ $status }}</p>
            <p class="text-xs text-base-content/40 mt-0.5">{{ $description }}</p>
        </div>

        <div class="flex items-center gap-2 flex-shrink-0">
            <span class="text-4xl font-bold {{ $countColor }}">{{ $count }}</span>
            {{-- Icon slot --}}
            <div class="text-base-content/20">{{ $slot }}</div>
        </div>
    </div>
</div>
