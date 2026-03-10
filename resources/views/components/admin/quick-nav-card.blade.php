@props([
    'title'    => '',
    'subtitle' => '',
    'href'     => '#',
    'iconBg'   => 'bg-primary/10',
])

<a href="{{ $href }}"
   class="bg-base-100 border border-base-300 p-5 flex items-center gap-4 hover:bg-base-200 transition-colors group">

    {{-- Icon container — default slot carries the SVG --}}
    <div class="w-12 h-12 {{ $iconBg }} flex items-center justify-center flex-shrink-0">
        {{ $slot }}
    </div>

    <div class="flex-1 min-w-0">
        <p class="font-semibold text-sm text-base-content">{{ $title }}</p>
        <p class="text-xs text-base-content/50 mt-0.5">{{ $subtitle }}</p>
    </div>

    {{-- Arrow --}}
    <svg xmlns="http://www.w3.org/2000/svg"
         class="h-4 w-4 text-base-content/25 group-hover:text-base-content/50 transition-colors flex-shrink-0"
         fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
    </svg>
</a>
