@props([
    'email' => '',
    'emailVerified' => false,
    'twoFactorEnabled' => false,
    'memberSince' => '',
    'accountRole' => 'Customer',
])

<div class="bg-base-100 border border-base-300 p-5">
    <h3 class="font-bold text-base mb-4 flex items-center justify-between">
        Account Status
        <a href="#" class="text-xs text-primary hover:underline">Settings</a>
    </h3>

    <div class="space-y-4">
        {{-- Email --}}
        <div class="flex items-center justify-between p-3 bg-base-200 rounded">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-primary" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/>
                    <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/>
                </svg>
                <div>
                    <p class="text-xs font-semibold text-base-content uppercase tracking-wide">Email</p>
                    <p class="text-sm text-base-content/70">{{ $email }}</p>
                </div>
            </div>
            <span class="badge {{ $emailVerified ? 'badge-success' : 'badge-error' }} text-xs">
                {{ $emailVerified ? 'Verified' : 'Disabled' }}
            </span>
        </div>

        {{-- 2FA --}}
        <div class="flex items-center justify-between p-3 bg-base-200 rounded">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 {{ $twoFactorEnabled ? 'text-success' : 'text-error' }}"
                    fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                        d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z"
                        clip-rule="evenodd" />
                </svg>
                <div>
                    <p class="text-xs font-semibold text-base-content uppercase tracking-wide">2FA</p>
                    <p class="text-sm text-base-content/70">{{ $twoFactorEnabled ? 'Enabled' : 'Not configured' }}</p>
                </div>
            </div>
            @if(!$twoFactorEnabled)
                <button class="btn btn-ghost btn-xs">ENABLE</button>
            @endif
        </div>

        {{-- Member Since --}}
        <div class="flex items-center justify-between p-3 bg-base-200 rounded">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-info" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v2H4a2 2 0 00-2 2v2h16V7a2 2 0 00-2-2h-1V3a1 1 0 10-2 0v2H7V3a1 1 0 00-1-1zm0 5a2 2 0 002 2h8a2 2 0 002-2H6z" clip-rule="evenodd" />
                </svg>
                <div>
                    <p class="text-xs font-semibold text-base-content uppercase tracking-wide">Member Since</p>
                    <p class="text-sm text-base-content/70">{{ $memberSince }}</p>
                </div>
            </div>
            <p class="text-xs text-success">Active customer</p>
        </div>

        {{-- Account Role --}}
        <div class="flex items-center justify-between p-3 bg-base-200 rounded">
            <div class="flex items-center gap-3">
                <svg class="w-5 h-5 text-warning" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z" />
                </svg>
                <div>
                    <p class="text-xs font-semibold text-base-content uppercase tracking-wide">Account Role</p>
                    <p class="text-sm text-base-content/70">{{ $accountRole }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
