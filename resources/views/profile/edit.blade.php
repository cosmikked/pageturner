@extends('layouts.app')

@section('content')
    <main class="max-w-7xl mx-auto px-4 py-8">
        {{-- Page Header --}}
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-base-content mb-2">{{ __('Profile Settings') }}</h1>
            <p class="text-base-content/60">{{ __('Manage your account settings, security, and preferences.') }}</p>
        </div>

        @if ($mustChangePassword ?? false)
            <div class="alert alert-warning mb-6">
                <span>{{ __('You must change your imported password before continuing to the rest of the app.') }}</span>
            </div>
        @endif

        {{-- Profile Sections Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- Update Profile Information --}}
            <div class="lg:col-span-2">
                @include('profile.partials.update-profile-information-form')
            </div>

            {{-- Update Password --}}
            <div class="lg:col-span-2">
                @include('profile.partials.update-password-form')
            </div>

            {{-- Verify Email --}}
            <div class="lg:col-span-2">
                @include('profile.partials.verify-email-form')
            </div>

            {{-- Two-Factor Authentication --}}
            <div class="lg:col-span-2">
                @include('profile.partials.two-factor-auth-form')
            </div>

            {{-- Delete Account --}}
            <div class="lg:col-span-2">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </main>
@endsection
