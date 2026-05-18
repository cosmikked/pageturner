<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditTrailService;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

class VerifyEmailController extends Controller
{
    /**
     * Mark the authenticated user's email address as verified.
     */
    public function __invoke(EmailVerificationRequest $request, AuditTrailService $auditTrailService): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));

            $auditTrailService->record(
                'email_verified',
                $request->user(),
                ['email_verified_at' => null],
                ['email_verified_at' => $request->user()->fresh()->email_verified_at?->toDateTimeString()],
                [],
                ['security', 'critical'],
                $request->user(),
            );
        }

        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
