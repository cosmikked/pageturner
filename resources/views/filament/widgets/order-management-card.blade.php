<x-filament-widgets::widget>
    <a href="{{ route('home') }}" class="block">
        <x-filament::section>
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center h-10 w-10 rounded-md bg-green-100">
                    <x-heroicon-m-shopping-bag class="h-5 w-5 text-green-600" />
                </div>
                <div class="flex-1 min-w-0">
                    <h3 class="text-sm font-semibold text-gray-900">Order Management</h3>
                    <p class="text-xs text-gray-500 truncate">{{ $count }} pending orders</p>
                </div>
            </div>
        </x-filament::section>
    </a>
</x-filament-widgets::widget>
