@extends('layouts.app')

@section('content')
    <div class="min-h-[calc(100vh-70px)] flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            {{-- Header Card --}}
            <div class="bg-base-100 border border-base-300 p-8 shadow-md">
                {{-- Icon --}}
                <div class="flex justify-center mb-6">
                    <div class="w-16 h-16 bg-primary/10 rounded-full flex items-center justify-center">
                        <svg class="w-8 h-8 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </div>
                </div>

                {{-- Title --}}
                <h1 class="text-2xl font-bold text-center text-base-content mb-2">
                    {{ __('Verify Email Address') }}
                </h1>

                <p class="text-center text-base-content/60 text-sm mb-6">
                    {{ __('Before proceeding with this action, we need you to verify your email address.') }}
                </p>

                {{-- Email Display --}}
                <div class="bg-base-200 p-4 mb-6 border border-base-300">
                    <p class="text-xs uppercase text-base-content/50 font-semibold mb-1">{{ __('Email Address') }}</p>
                    <p class="text-base-content font-medium break-all">{{ Auth::user()->email }}</p>
                </div>

                {{-- Main Message --}}
                <div class="bg-info/10 border border-info/20 p-4 mb-6">
                    <div class="flex gap-3">
                        <svg class="w-5 h-5 text-info flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd"
                                d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                clip-rule="evenodd" />
                        </svg>
                        <p class="text-sm text-base-content/70">
                            {{ __('We\'ve sent a verification link to your email. Please click on it to verify your account.') }}
                        </p>
                    </div>
                </div>

                {{-- Success Message --}}
                @if (session('status') == 'verification-link-sent')
                    <div class="alert alert-success mb-6">
                        <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-sm">{{ __('A new verification link has been sent to your email address.') }}</span>
                    </div>
                @endif

                <x-rate-limit-alert class="mb-6" />

                {{-- Resend Form --}}
                <form method="POST" action="{{ route('verification.send') }}" class="mb-6">
                    @csrf
                    <button type="submit" class="btn btn-primary w-full">
                        {{ __('Resend Verification Email') }}
                    </button>
                </form>

                {{-- Divider --}}
                {{-- <div class="divider my-4"></div> --}}

                {{-- Logout Button --}}
                {{-- <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-ghost w-full">
                        {{ __('Log Out') }}
                    </button>
                </form> --}}
            </div>

            {{-- Helpful Info --}}
            {{-- <div class="mt-8 text-center text-sm text-base-content/60">
                <p class="mb-3">{{ __('Didn\'t receive the email?') }}</p>
                <ul class="space-y-2">
                    <li>✓ {{ __('Check your spam folder') }}</li>
                    <li>✓ {{ __('Try resending the link') }}</li>
                    <li>✓ {{ __('Verify you entered the correct email') }}</li>
                </ul>
            </div> --}}
        </div>
    </div>
@endsection
