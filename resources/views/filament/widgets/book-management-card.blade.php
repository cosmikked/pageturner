<x-filament-widgets::widget>
    <a href="{{ route('home') }}" class="block">
        <x-filament::section>
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center h-10 w-10 rounded-md bg-orange-100">
                    <x-heroicon-m-book-open class="h-5 w-5 text-orange-600" />
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-sm font-semibold text-gray-900">Book Management</h3>
                    <p class="text-xs text-gray-500 truncate">{{ $count }} books listed</p>
                </div>
            </div>
        </x-filament::section>
    </a>
</x-filament-widgets::widget>
