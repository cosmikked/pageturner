@props([
    'label'       => '',
    'value'       => '0',
    'subLabel'    => '',
    'accentColor' => 'bg-info',
    'labelClass'  => 'text-xs font-semibold text-base-content/40 uppercase tracking-wide',
    'subLabelClass' => 'text-xs text-success mt-1',
])

<div class="bg-base-100 border border-base-300 overflow-hidden">
    {{-- Colored top accent strip --}}
    <div class="h-1 {{ $accentColor }}"></div>

    <div class="p-5 flex items-center justify-between gap-4">
        <div>
            <p class="{{ $labelClass }}">{{ $label }}</p>
            <p class="text-3xl font-bold text-base-content mt-1">{{ $value }}</p>
            <p class="{{ $subLabelClass }}">{{ $subLabel }}</p>
        </div>

        {{-- Icon slot --}}
        <div class="text-base-content/10 flex-shrink-0">
            {{ $slot }}
        </div>
    </div>
</div>
