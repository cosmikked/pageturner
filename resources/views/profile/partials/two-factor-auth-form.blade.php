<section class="bg-base-100 border border-base-300 p-6">
    <header class="mb-6">
        <h2 class="text-lg font-bold text-base-content">
            {{ __('Two-Factor Authentication') }}
        </h2>
        <p class="mt-2 text-sm text-base-content/60">
            {{ __('Add an extra layer of security to your account by enabling two-factor authentication.') }}
        </p>
    </header>

    <div class="space-y-4">
        {{-- 2FA Status --}}
        <div class="bg-base-200 rounded-lg p-4 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 {{ $user->two_factor_secret ? 'text-success' : 'text-warning' }}"
                    fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"
                        clip-rule="evenodd" />
                </svg>
                <div>
                    <p class="font-medium text-base-content">
                        {{ $user->two_factor_secret ? __('Two-Factor Authentication Enabled') : __('Two-Factor Authentication Disabled') }}
                    </p>
                    <p class="text-sm text-base-content/60">
                        {{ $user->two_factor_secret ? __('Your account is secured with 2FA.') : __('Secure your account with 2FA.') }}
                    </p>
                </div>
            </div>
            @if (!$user->two_factor_secret)
                <button class="btn btn-sm btn-primary" x-on:click="$dispatch('open-modal', 'enable-2fa')">
                    {{ __('Enable') }}
                </button>
            @else
                <button class="btn btn-sm btn-error" x-on:click="$dispatch('open-modal', 'disable-2fa')">
                    {{ __('Disable') }}
                </button>
            @endif
        </div>

        {{-- Backup Codes --}}
        @if ($user->two_factor_secret)
            <div class="bg-base-200 rounded-lg p-4">
                <h3 class="font-medium text-base-content mb-3">{{ __('Backup Codes') }}</h3>
                <p class="text-sm text-base-content/60 mb-3">
                    {{ __('Save these backup codes in a safe place. You can use them to access your account if you lose access to your authentication device.') }}
                </p>
                <div class="bg-base-100 p-3 rounded font-mono text-sm text-base-content/70 max-h-40 overflow-y-auto">
                    @foreach (explode(',', $user->two_factor_recovery_codes ?? '') as $code)
                        <div>{{ trim($code) }}</div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    {{-- Enable 2FA Modal --}}
    <x-modal name="enable-2fa" :show="false" focusable>
        <div class="p-6">
            <h2 class="text-lg font-bold text-base-content mb-4">{{ __('Enable Two-Factor Authentication') }}</h2>

            <p class="text-sm text-base-content/70 mb-4">
                {{ __('Scan this QR code with your authenticator app and enter the verification code below.') }}
            </p>

            {{-- Placeholder for QR Code --}}
            <div class="bg-base-200 rounded p-4 mb-4 text-center">
                <p class="text-sm text-base-content/60">{{ __('QR Code will be displayed here') }}</p>
            </div>

            <form method="POST" action="#" class="space-y-4">
                @csrf

                <div>
                    <label for="verification_code" class="label">
                        <span class="label-text font-medium">{{ __('Verification Code') }}</span>
                    </label>
                    <input id="verification_code" type="text" name="code" required class="input input-bordered w-full"
                        placeholder="{{ __('Enter 6-digit code') }}" maxlength="6" />
                </div>

                <div class="flex gap-3 justify-end">
                    <button type="button" x-on:click="$dispatch('close')" class="btn btn-ghost">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="btn btn-primary">
                        {{ __('Enable 2FA') }}
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    {{-- Disable 2FA Modal --}}
    <x-modal name="disable-2fa" :show="false" focusable>
        <div class="p-6">
            <h2 class="text-lg font-bold text-base-content mb-4 text-warning">
                {{ __('Disable Two-Factor Authentication') }}</h2>

            <p class="text-sm text-base-content/70 mb-4">
                {{ __('Are you sure you want to disable two-factor authentication? Your account will be less secure.') }}
            </p>

            <form method="POST" action="#" class="space-y-4">
                @csrf
                @method('DELETE')

                <div>
                    <label for="password" class="label">
                        <span class="label-text font-medium">{{ __('Password') }}</span>
                    </label>
                    <input id="password" type="password" name="password" required class="input input-bordered w-full"
                        placeholder="{{ __('Enter your password') }}" />
                </div>

                <div class="flex gap-3 justify-end">
                    <button type="button" x-on:click="$dispatch('close')" class="btn btn-ghost">
                        {{ __('Cancel') }}
                    </button>
                    <button type="submit" class="btn btn-error">
                        {{ __('Disable 2FA') }}
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
</section>