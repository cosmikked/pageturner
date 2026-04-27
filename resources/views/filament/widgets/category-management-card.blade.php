<x-filament-widgets::widget>
    <a href="{{ route('home') }}" class="block">
        <x-filament::section>
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center h-10 w-10 rounded-md bg-blue-100">
                    <x-heroicon-m-document-text class="h-5 w-5 text-blue-600" />
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-sm font-semibold text-gray-900">Category Management</h3>
                    <p class="text-xs text-gray-500 truncate">{{ $count }} active categories</p>
                </div>
            </div>
        </x-filament::section>
    </a>
</x-filament-widgets::widget>
