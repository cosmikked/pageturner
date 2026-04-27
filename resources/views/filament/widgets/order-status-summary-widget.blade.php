<x-filament::section>
    <div class="grid gap-3 md:grid-cols-5">
        <!-- Pending -->
        <div class="border-l-4 border-yellow-500 rounded p-3">
            <p class="text-xs font-medium text-gray-600 uppercase">Pending</p>
            <p class="text-xs text-gray-500">Being processed</p>
            <p class="text-2xl font-bold text-yellow-600 mt-2">{{ $pending }}</p>
        </div>

        <!-- Processing -->
        <div class="border-l-4 border-blue-500 rounded p-3">
            <p class="text-xs font-medium text-gray-600 uppercase">Processing</p>
            <p class="text-xs text-gray-500">Being prepared</p>
            <p class="text-2xl font-bold text-blue-600 mt-2">{{ $processing }}</p>
        </div>

        <!-- Shipped -->
        <div class="border-l-4 border-cyan-500 rounded p-3">
            <p class="text-xs font-medium text-gray-600 uppercase">Shipped</p>
            <p class="text-xs text-gray-500">In transit</p>
            <p class="text-2xl font-bold text-cyan-600 mt-2">{{ $shipped }}</p>
        </div>

        <!-- Completed -->
        <div class="border-l-4 border-green-500 rounded p-3">
            <p class="text-xs font-medium text-gray-600 uppercase">Completed</p>
            <p class="text-xs text-gray-500">Delivered</p>
            <p class="text-2xl font-bold text-green-600 mt-2">{{ $completed }}</p>
        </div>

        <!-- Cancelled -->
        <div class="border-l-4 border-red-500 rounded p-3">
            <p class="text-xs font-medium text-gray-600 uppercase">Cancelled</p>
            <p class="text-xs text-gray-500">Cancelled</p>
            <p class="text-2xl font-bold text-red-600 mt-2">{{ $cancelled }}</p>
        </div>
    </div>
</x-filament::section>