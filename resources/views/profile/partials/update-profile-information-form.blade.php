<section class="bg-base-100 border border-base-300 p-6">
    <header class="mb-6">
        <h2 class="text-lg font-bold text-base-content">
            {{ __('Profile Information') }}
        </h2>

        <p class="mt-2 text-sm text-base-content/60">
            {{ __("Update your account's profile information and email address.") }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="space-y-4">
        @csrf
        @method('patch')

        {{-- Name Field --}}
        <div>
            <label for="name" class="label">
                <span class="label-text font-medium">{{ __('Name') }}</span>
            </label>
            <input id="name" name="name" type="text"
                class="input input-bordered w-full @error('name') input-error @enderror"
                value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                placeholder="{{ __('Your full name') }}" />
            @error('name')
                <label class="label">
                    <span class="label-text-alt text-error">{{ $message }}</span>
                </label>
            @enderror
        </div>

        {{-- Email Field --}}
        <div>
            <label for="email" class="label">
                <span class="label-text font-medium">{{ __('Email') }}</span>
            </label>
            <input id="email" name="email" type="email"
                class="input input-bordered w-full @error('email') input-error @enderror"
                value="{{ old('email', $user->email) }}" required autocomplete="username"
                placeholder="{{ __('your@email.com') }}" />
            @error('email')
                <label class="label">
                    <span class="label-text-alt text-error">{{ $message }}</span>
                </label>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                <div class="mt-3 p-3 bg-warning/10 border border-warning rounded text-sm text-base-content">
                    <p class="mb-2">
                        {{ __('Your email address is unverified.') }}
                    </p>

                    <button form="send-verification" class="link link-primary text-sm font-medium">
                        {{ __('Click here to re-send the verification email.') }}
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <div class="alert alert-success mt-2 text-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-4 w-4" fill="none"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ __('A new verification link has been sent to your email address.') }}</span>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- Form Actions --}}
        <div class="flex items-center gap-3 pt-4">
            <button type="submit" class="btn btn-primary">
                {{ __('Save') }}
            </button>

            @if (session('status') === 'profile-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-success font-medium">
                    {{ __('Saved successfully.') }}
                </p>
            @endif
        </div>
    </form>
</section>