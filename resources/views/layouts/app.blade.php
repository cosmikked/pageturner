<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="pageturner">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>

    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @if($heading ?? false)
                <x-header :heading="$heading" :subtitle="$subtitle ?? ''" />
            @endif

            <!-- Page Content -->
            <main>
                <div class="mx-auto max-w-7xl px-4 pt-4 sm:px-6 lg:px-8">
                    @if (session('success'))
                        <div class="alert alert-success mb-4">
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-error mb-4">
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif
                    @if (session('warning'))
                        <div class="alert alert-warning mb-4">
                            <span>{{ session('warning') }}</span>
                        </div>
                    @endif
                </div>
                @yield('content')
            </main>
        </div>
        <x-support-chat />
    </body>

</html>
