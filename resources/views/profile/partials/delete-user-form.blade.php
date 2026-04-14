<section class="bg-base-100 border border-base-300 border-error p-6">
    <header class="mb-6">
        <h2 class="text-lg font-bold text-error">
            {{ __('Delete Account') }}
        </h2>

        <p class="mt-2 text-sm text-base-content/60">
            {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}
        </p>
    </header>

    <button class="btn btn-error btn-outline" x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
        {{ __('Delete Account') }}
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <div class="p-6">
            <h2 class="text-lg font-bold text-error mb-4">
                {{ __('Delete Account') }}
            </h2>

            <p class="text-sm text-base-content/70 mb-4">
                {{ __('Are you sure you want to delete your account? Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm.') }}
            </p>

            <form method="post" action="{{ route('profile.destroy') }}" class="space-y-4">
                @csrf
                @method('delete')

                <div>
                    <label for="password" class="label">
                        <span class="label-text font-medium">{{ __('Password') }}</span>
                    </label>
                    <input id="password" name="password" type="password"
                        class="input input-bordered w-full @error('userDeletion.password') input-error @enderror"
                        placeholder="{{ __('Enter your password') }}" />

                    @error('userDeletion.password')
                        <label class="label">
                            <span class="label-text-alt text-error">{{ $message }}</span>
                        </label>
                    @enderror
                </div>

                <div class="flex gap-3 justify-end pt-4">
                    <button type="button" class="btn btn-ghost" x-on:click="$dispatch('close')">
                        {{ __('Cancel') }}
                    </button>

                    <button type="submit" class="btn btn-error">
                        {{ __('Delete Account') }}
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
</section>