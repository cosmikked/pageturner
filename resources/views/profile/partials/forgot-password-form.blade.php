<section class="bg-base-100 border border-base-300 p-6">
    <header class="mb-6">
        <h2 class="text-lg font-bold text-base-content">
            {{ __('Forgot Password') }}
        </h2>
        <p class="mt-2 text-sm text-base-content/60">
            {{ __('Forgot your password? No problem. Just provide your email address and we will send you a password reset link.') }}
        </p>
    </header>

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

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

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

        <div class="flex items-center gap-4">
            <button type="submit" class="btn btn-primary">
                {{ __('Email Password Reset Link') }}
            </button>
        </div>
    </form>
</section>