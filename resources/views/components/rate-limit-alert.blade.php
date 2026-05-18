@php
    $rateLimit = session('rate_limit');
    $hasRateLimit = is_array($rateLimit) && isset($rateLimit['retry_after']);
@endphp

@if ($hasRateLimit)
    <div
        x-data="rateLimitCountdown(@js($rateLimit))"
        x-init="init()"
        x-show="remainingSeconds > 0"
        class="{{ $attributes->get('class') }}"
    >
        <div class="alert alert-warning">
            <svg xmlns="http://www.w3.org/2000/svg" class="stroke-current shrink-0 h-6 w-6" fill="none"
                viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 9v4m0 4h.01M10.29 3.86l-7.23 12.5A1 1 0 003.93 18h16.14a1 1 0 00.87-1.64l-7.23-12.5a1 1 0 00-1.74 0z" />
            </svg>
            <div>
                <div class="font-medium" x-text="message"></div>
                <div class="text-sm">
                    Try again in
                    <span class="font-semibold" x-text="formattedRemaining"></span>.
                </div>
            </div>
        </div>
    </div>
@endif
