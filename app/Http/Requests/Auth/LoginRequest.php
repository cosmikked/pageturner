<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Services\AuditTrailService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey());

            $targetUser = User::query()->where('email', $this->string('email'))->first();

            app(AuditTrailService::class)->record(
                'login_failed',
                $targetUser ?? User::class,
                [],
                ['email' => (string) $this->string('email')],
                ['reason' => 'invalid_credentials'],
                ['auth', 'critical'],
                null,
                $targetUser?->id ?? 0
            );

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout($this));

        $targetUser = User::query()->where('email', $this->string('email'))->first();

        app(AuditTrailService::class)->record(
            'login_lockout',
            $targetUser ?? User::class,
            [],
            ['email' => (string) $this->string('email')],
            ['seconds' => RateLimiter::availableIn($this->throttleKey())],
            ['auth', 'critical'],
            null,
            $targetUser?->id ?? 0
        );

        $seconds = RateLimiter::availableIn($this->throttleKey());

        if ($this->hasSession()) {
            $this->session()->flash('rate_limit', [
                'message' => 'Too many login attempts. Please try again in a moment.',
                'retry_after' => $seconds,
                'available_at' => now()->addSeconds($seconds)->toIso8601String(),
                'scope' => 'login_lockout',
            ]);
        }

        throw ValidationException::withMessages([
            'rate_limit' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the rate limiting throttle key for the request.
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
