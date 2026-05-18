<x-guest-layout>
    @php($nonRateLimitErrors = collect($errors->all())->reject(fn ($error) => $error === $errors->first('rate_limit'))->values())
    <section class="bg-base-100 border border-base-300 p-6 rounded-lg">
        <header class="mb-6">
            <h2 class="text-lg font-bold text-base-content">
                {{ __('Reset Password') }}
            </h2>
            <p class="mt-2 text-sm text-base-content/60">
                {{ __('Enter your email and new password to reset your account.') }}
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

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
            @csrf

            <!-- Password Reset Token -->
            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <!-- Email Address -->
            <div>
                <label for="email" class="label">
                    <span class="label-text font-medium">{{ __('Email') }}</span>
                </label>
                <input id="email" type="email" name="email" :value="old('email', $request->email)" required autofocus
                    autocomplete="username" class="input input-bordered w-full @error('email') input-error @enderror"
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
                    placeholder="{{ __('Enter new password') }}" />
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
                    placeholder="{{ __('Confirm password') }}" />
                @error('password_confirmation')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <div class="flex items-center gap-4 pt-2">
                <button type="submit" class="btn btn-primary">
                    {{ __('Reset Password') }}
                </button>
                <a href="{{ route('login') }}" class="link link-hover text-sm">
                    {{ __('Back to login') }}
                </a>
            </div>
        </form>
    </section>
</x-guest-layout>
