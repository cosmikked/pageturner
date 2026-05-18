<?php

namespace App\Services;

use App\Models\ApiRateLimit;
use Illuminate\Http\Request;

class RateLimitTelemetryService
{
    public function record(
        Request $request,
        string $scope,
        string $limiterKey,
        int $limit,
        int $remaining,
        bool $throttled,
        int $retryAfter = 0,
    ): void {
        $attributes = [
            'user_id' => $request->user()?->getKey(),
            'limiter_key' => $limiterKey,
            'scope' => $scope,
            'endpoint' => $request->path() === '/' ? '/' : '/'.ltrim($request->path(), '/'),
            'ip_address' => $request->ip(),
        ];

        $values = [
            'last_hit_at' => now(),
            'throttled' => $throttled,
            'metadata' => [
                'limit' => $limit,
                'remaining' => $remaining,
                'retry_after' => $retryAfter,
                'method' => $request->method(),
                'route_name' => $request->route()?->getName(),
            ],
        ];

        $existing = ApiRateLimit::query()->where($attributes)->first();

        if ($existing) {
            $existing->fill($values);
            $existing->hit_count++;
            $existing->save();

            return;
        }

        ApiRateLimit::query()->create($attributes + $values + [
            'hit_count' => 1,
        ]);
    }
}
