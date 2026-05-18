<x-guest-layout>
    @php($nonRateLimitErrors = collect($errors->all())->reject(fn ($error) => $error === $errors->first('rate_limit'))->values())
    <section class="bg-base-100 p-6">
        <header class="mb-6">
            <h2 class="text-lg font-bold text-base-content">
                {{ __('Create Account') }}
            </h2>
            <p class="mt-2 text-sm text-base-content/60">
                {{ __('Join us today and start exploring our collection of books.') }}
            </p>
        </header>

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

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf

            <!-- Name -->
            <div>
                <label for="name" class="label">
                    <span class="label-text font-medium">{{ __('Full Name') }}</span>
                </label>
                <input id="name" type="text" name="name" :value="old('name')" required autofocus autocomplete="name"
                    class="input input-bordered w-full @error('name') input-error @enderror"
                    placeholder="{{ __('Enter your full name') }}" />
                @error('name')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <!-- Email Address -->
            <div>
                <label for="email" class="label">
                    <span class="label-text font-medium">{{ __('Email') }}</span>
                </label>
                <input id="email" type="email" name="email" :value="old('email')" required autocomplete="username"
                    class="input input-bordered w-full @error('email') input-error @enderror"
                    placeholder="{{ __('Enter your email address') }}" />
                @error('email')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <!-- Password -->
            <div>
                <label for="password" class="label">
                    <span class="label-text font-medium">{{ __('Password') }}</span>
                </label>
                <input id="password" type="password" name="password" required autocomplete="new-password"
                    class="input input-bordered w-full @error('password') input-error @enderror"
                    placeholder="{{ __('Enter your password') }}" />
                @error('password')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <!-- Confirm Password -->
            <div>
                <label for="password_confirmation" class="label">
                    <span class="label-text font-medium">{{ __('Confirm Password') }}</span>
                </label>
                <input id="password_confirmation" type="password" name="password_confirmation" required
                    autocomplete="new-password"
                    class="input input-bordered w-full @error('password_confirmation') input-error @enderror"
                    placeholder="{{ __('Confirm your password') }}" />
                @error('password_confirmation')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <div class="flex items-center gap-4 pt-2">
                <button type="submit" class="btn btn-primary">
                    {{ __('Register') }}
                </button>
            </div>

            <div class="text-center text-sm text-base-content/60 pt-4 border-t border-base-300">
                {{ __('Already have an account?') }}
                <a href="{{ route('login') }}" class="link link-primary font-medium">
                    {{ __('Log in here') }}
                </a>
            </div>
        </form>
    </section>
</x-guest-layout>
