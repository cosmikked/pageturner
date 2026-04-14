<section class="bg-base-100 border border-base-300 p-6 ">
    <header class="mb-6">
        <h2 class="text-lg font-bold text-base-content">
            {{ __('Update Password') }}
        </h2>

        <p class="mt-2 text-sm text-base-content/60">
            {{ __('Ensure your account is using a long, random password to stay secure.') }}
        </p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        @method('put')

        {{-- Current Password --}}
        <div>
            <label for="update_password_current_password" class="label">
                <span class="label-text font-medium">{{ __('Current Password') }}</span>
            </label>
            <input id="update_password_current_password" name="current_password" type="password"
                class="input input-bordered w-full @error('updatePassword.current_password') input-error @enderror"
                autocomplete="current-password" placeholder="{{ __('Enter current password') }}" />
            @error('updatePassword.current_password')
                <label class="label">
                    <span class="label-text-alt text-error">{{ $message }}</span>
                </label>
            @enderror
        </div>

        {{-- New Password --}}
        <div>
            <label for="update_password_password" class="label">
                <span class="label-text font-medium">{{ __('New Password') }}</span>
            </label>
            <input id="update_password_password" name="password" type="password"
                class="input input-bordered w-full @error('updatePassword.password') input-error @enderror"
                autocomplete="new-password" placeholder="{{ __('Enter new password') }}" />
            @error('updatePassword.password')
                <label class="label">
                    <span class="label-text-alt text-error">{{ $message }}</span>
                </label>
            @enderror
        </div>

        {{-- Confirm Password --}}
        <div>
            <label for="update_password_password_confirmation" class="label">
                <span class="label-text font-medium">{{ __('Confirm Password') }}</span>
            </label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password"
                class="input input-bordered w-full @error('updatePassword.password_confirmation') input-error @enderror"
                autocomplete="new-password" placeholder="{{ __('Confirm new password') }}" />
            @error('updatePassword.password_confirmation')
                <label class="label">
                    <span class="label-text-alt text-error">{{ $message }}</span>
                </label>
            @enderror
        </div>

        {{-- Form Actions --}}
        <div class="flex items-center gap-3 pt-4">
            <button type="submit" class="btn btn-primary">
                {{ __('Save') }}
            </button>

            @if (session('status') === 'password-updated')
                <p x-data="{ show: true }" x-show="show" x-transition x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-success font-medium">
                    {{ __('Password updated successfully.') }}
                </p>
            @endif
        </div>
    </form>
</section>