<x-guest-layout>
    @php($nonRateLimitErrors = collect($errors->all())->reject(fn ($error) => $error === $errors->first('rate_limit'))->values())
    <section class=" p-6">
        <header class="mb-6">
            <h2 class="text-lg font-bold text-base-content">
                {{ __('Forgot Password') }}
            </h2>
            <p class="mt-2 text-sm text-base-content/60">
                {{ __('No problem. Just provide your email address and we will email you a password reset link that will allow you to choose a new one.') }}
            </p>
        </header>

        <!-- Session Status -->
        <div class="mb-4">
            @if (session('status'))
                <div class="alert alert-success">
                    <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif
        </div>

        <x-rate-limit-alert class="mb-4" />

        <!-- Error Messages -->
        @if ($nonRateLimitErrors->isNotEmpty())
            <div class="mb-4">
                <div class="alert alert-error">
                    <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 14l-2-2m0 0l-2-2m2 2l2-2m-2 2l-2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        @foreach ($nonRateLimitErrors as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf

            <!-- Email Address -->
            <div>
                <label for="email" class="label">
                    <span class="label-text font-medium">{{ __('Email') }}</span>
                </label>
                <input id="email" type="email" name="email" :value="old('email')" required autofocus
                    class="input input-bordered w-full @error('email') input-error @enderror"
                    placeholder="{{ __('Enter your email address') }}" />
                @error('email')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <div class="flex items-center gap-4 pt-2">
                <button type="submit" class="btn btn-primary">
                    {{ __('Email Password Reset Link') }}
                </button>
                <a href="{{ route('login') }}" class="btn btn-primary btn-outline flex-1">
                    {{ __('Back to login') }}
                </a>
            </div>
        </form>
    </section>
</x-guest-layout>
