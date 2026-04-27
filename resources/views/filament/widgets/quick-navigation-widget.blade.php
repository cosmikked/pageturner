<x-filament-widgets::widget>
    <x-filament::section>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
            <!-- Book Management -->

            <a href="{{ route('home') }}" class="group">
                <div
                    class="rounded-lg border border-gray-200 p-3 hover:border-orange-500 hover:bg-orange-50 transition-all">
                    <div class="flex items-center gap-3">
                        <div class="flex-shrink-0">
                            <div class="flex items-center justify-center h-10 w-10 rounded-md bg-orange-100">
                                <x-heroicon-m-book-open class="h-5 w-5 text-orange-600" />
                            </div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold text-gray-900">Book Management</h3>
                            <p class="text-xs text-gray-500 truncate">{{ $books }} books listed</p>
                        </div>
                    </div>
                </div>
            </a>


    </x-filament::section>
</x-filament-widgets::widget>