@props(['heading' => '', 'subtitle' => ''])

<header class="bg-slate-900 text-white py-12 px-4">
    <div class="max-w-7xl mx-auto text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-3">{{ $heading }}</h1>
        @if($subtitle)
            <p class="text-lg text-gray-300">{{ $subtitle }}</p>
        @endif
    </div>
</header>