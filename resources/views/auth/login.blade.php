<x-guest-layout>
    <section>
        <header class="bg-base-100 p-6">
            <h2 class="text-2xl font-bold text-base-content text-center">
                {{ __('Log in') }}
            </h2>
            <p class="mt-2 text-sm text-base-content/60">
                {{ __('Welcome back! Enter your credentials to access your account.') }}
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

        <!-- Error Messages -->
        @if ($errors->any())
            <div class="mb-4">
                <div class="alert alert-error">
                    <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M10 14l-2-2m0 0l-2-2m2 2l2-2m-2 2l-2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div>
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf

            <!-- Email Address -->
            <div>
                <label for="email" class="label">
                    <span class="label-text font-medium">{{ __('Email') }}</span>
                </label>
                <input id="email" type="email" name="email" :value="old('email')" required autofocus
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
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    class="input input-bordered w-full @error('password') input-error @enderror"
                    placeholder="{{ __('Enter your password') }}" />
                @error('password')
                    <label class="label">
                        <span class="label-text-alt text-error">{{ $message }}</span>
                    </label>
                @enderror
            </div>

            <div class="flex items-center gap-4 pt-2">
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="link link-hover text-sm">
                        {{ __('Forgot your password?') }}
                    </a>
                @endif
                <button type="submit" class="btn btn-primary ml-auto">
                    {{ __('Log in') }}
                </button>
            </div>

            @if (Route::has('register'))
                <div class="text-center text-sm text-base-content/60 pt-4 border-t border-base-300">
                    {{ __('Don\'t have an account?') }}
                    <a href="{{ route('register') }}" class="link link-primary font-medium">
                        {{ __('Register here') }}
                    </a>
                </div>
            @endif
        </form>
    </section>
</x-guest-layout>