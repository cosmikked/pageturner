<section class="bg-base-100 border border-base-300 p-6 flex flex-col">
    <header class="mb-6">
        <h2 class="text-lg font-bold text-base-content">
            {{ __('Verify Email Address') }}
        </h2>
        <p class="mt-2 text-sm text-base-content/60">
            {{ __('Keep your email address verified to access all features of your account.') }}
        </p>
    </header>

    <div class="space-y-4 flex-1">
        {{-- Email Verification Status --}}
        <div class="bg-base-200 rounded-lg p-4 flex items-start gap-4">
            <div class="flex-1">
                <div class="flex items-center gap-2">
                    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                        <div class="badge badge-warning">Unverified</div>
                        <span class="text-sm font-medium text-base-content">{{ $user->email }}</span>
                    @else
                        <div class="badge badge-success">Verified</div>
                        <span class="text-sm font-medium text-base-content">{{ $user->email }}</span>
                    @endif
                </div>

                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && !$user->hasVerifiedEmail())
                    <p class="mt-3 text-sm text-base-content/70">
                        {{ __('Your email address is unverified. We have sent you a verification link.') }}
                    </p>

                    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                        @csrf
                    </form>

                    <button form="send-verification" class="btn btn-sm btn-primary mt-4">
                        {{ __('Resend Verification Email') }}
                    </button>

                    @if (session('status') === 'verification-link-sent')
                        <div class="alert alert-success mt-4 text-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ __('A new verification link has been sent to your email address.') }}</span>
                        </div>
                    @endif
                @else
                    <p class="mt-4 text-sm text-success font-medium">
                        {{ __('Your email address has been verified.') }}
                    </p>
                    <p class="mt-2 text-xs text-base-content/50">
                        {{ __('You can now access all features of your account without restrictions.') }}
                    </p>
                @endif
            </div>
        </div>
    </div>
</section>