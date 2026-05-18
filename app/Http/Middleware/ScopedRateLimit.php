<?php

namespace App\Http\Middleware;

use App\Services\RateLimitTelemetryService;
use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ScopedRateLimit
{
    public function __construct(
        private readonly RateLimiter $rateLimiter,
        private readonly RateLimitTelemetryService $telemetryService,
    ) {
    }

    public function handle(Request $request, Closure $next, string $scope): Response
    {
        $profile = config("rate_limits.scopes.{$scope}");

        abort_unless(is_array($profile), 500, "Undefined rate limit scope [{$scope}].");

        $maxAttempts = (int) ($profile['max_attempts'] ?? 0);
        $decaySeconds = (int) ($profile['decay_seconds'] ?? 60);
        $limiterKey = $this->limiterKey($request, $scope);

        if ($this->rateLimiter->tooManyAttempts($limiterKey, $maxAttempts)) {
            $retryAfter = $this->rateLimiter->availableIn($limiterKey);
            $remaining = 0;

            $this->telemetryService->record($request, $scope, $limiterKey, $maxAttempts, $remaining, true, $retryAfter);

            return $this->throttledResponse($request, $maxAttempts, $remaining, $retryAfter);
        }

        $this->rateLimiter->hit($limiterKey, $decaySeconds);
        $remaining = max(0, $this->rateLimiter->remaining($limiterKey, $maxAttempts));

        $this->telemetryService->record($request, $scope, $limiterKey, $maxAttempts, $remaining, false);

        $response = $next($request);

        return $this->withHeaders($response, $maxAttempts, $remaining, 0);
    }

    private function limiterKey(Request $request, string $scope): string
    {
        $identifier = $request->user()?->getAuthIdentifier()
            ? 'user:'.$request->user()->getAuthIdentifier()
            : 'ip:'.$request->ip();

        return "{$scope}|{$identifier}";
    }

    private function throttledResponse(Request $request, int $limit, int $remaining, int $retryAfter): Response
    {
        if ($request->expectsJson()) {
            return $this->withHeaders(new JsonResponse([
                'message' => 'Too many requests.',
                'error' => 'rate_limited',
                'limit' => $limit,
                'remaining' => $remaining,
                'retry_after' => $retryAfter,
            ], 429), $limit, $remaining, $retryAfter);
        }

        if ($request->isMethodSafe()) {
            return $this->withHeaders(response(
                "Too many requests. Please retry in {$retryAfter} seconds.",
                429
            ), $limit, $remaining, $retryAfter);
        }

        return $this->withHeaders(
            redirect()->back()
                ->with('rate_limit', [
                    'message' => 'Too many requests. Please retry in a moment.',
                    'retry_after' => $retryAfter,
                    'available_at' => now()->addSeconds($retryAfter)->toIso8601String(),
                    'scope' => $request->route()?->getName(),
                ])
                ->withErrors([
                    'rate_limit' => "Too many requests. Please retry in {$retryAfter} seconds.",
                ]),
            $limit,
            $remaining,
            $retryAfter,
        );
    }

    private function withHeaders(Response|RedirectResponse $response, int $limit, int $remaining, int $retryAfter): Response
    {
        $response->headers->set('X-RateLimit-Limit', (string) $limit);
        $response->headers->set('X-RateLimit-Remaining', (string) $remaining);

        if ($retryAfter > 0) {
            $response->headers->set('Retry-After', (string) $retryAfter);
        }

        return $response;
    }
}
