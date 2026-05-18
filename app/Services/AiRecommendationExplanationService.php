<?php

namespace App\Services;

use App\Ai\RecommendationExplanationAgent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class AiRecommendationExplanationService
{
    public function attachExplanations(Collection $recommendations, array $userSummary = [], string $placement = 'dashboard'): Collection
    {
        if ($recommendations->isEmpty()) {
            return $recommendations;
        }

        if (! $this->enabled()) {
            return $this->applyExplanations($recommendations, []);
        }

        $cacheKey = $this->cacheKey($recommendations, $userSummary, $placement);

        try {
            $explanations = Cache::remember(
                $cacheKey,
                now()->addMinutes((int) config('recommendations.gemini.cache_ttl', 60)),
                fn () => $this->generateExplanations($recommendations, $userSummary, $placement)
            );
        } catch (Throwable $e) {
            Log::warning('Gemini recommendation explanation generation failed.', [
                'placement' => $placement,
                'message' => $e->getMessage(),
            ]);

            $explanations = [];
        }

        return $this->applyExplanations($recommendations, $explanations);
    }

    private function enabled(): bool
    {
        return (bool) config('recommendations.gemini.enabled', false)
            && filled(config('ai.providers.gemini.key'));
    }

    private function generateExplanations(Collection $recommendations, array $userSummary, string $placement): array
    {
        $payload = [
            'placement' => $placement,
            'user_summary' => $userSummary,
            'recommendations' => $recommendations->map(function (array $recommendation) {
                $book = $recommendation['book'];

                return [
                    'book_id' => $book->id,
                    'title' => $book->title,
                    'author' => $book->author,
                    'category' => $book->category?->name,
                    'average_rating' => (float) ($book->average_rating ?? 0),
                    'description_snippet' => Str::limit((string) $book->description, 180),
                    'reason_tags' => $recommendation['reason_tags'],
                    'fallback_reason' => $recommendation['fallback_reason'],
                ];
            })->values()->all(),
        ];

        $prompt = "Generate recommendation reasons for these books.\n".
            "Use the provided JSON only.\n".
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $response = RecommendationExplanationAgent::make()->prompt($prompt);
        $structured = $response->structured['recommendations'] ?? [];

        if (! is_array($structured)) {
            return [];
        }

        return collect($structured)
            ->filter(fn ($item) => is_array($item) && isset($item['book_id'], $item['reason']))
            ->mapWithKeys(function (array $item) {
                $reason = Str::of((string) $item['reason'])->squish()->trim()->value();

                if ($reason === '') {
                    return [];
                }

                return [(int) $item['book_id'] => Str::limit($reason, 120, '')];
            })
            ->all();
    }

    private function applyExplanations(Collection $recommendations, array $explanations): Collection
    {
        return $recommendations->map(function (array $recommendation) use ($explanations) {
            $bookId = $recommendation['book']->id;
            $reason = $explanations[$bookId] ?? $recommendation['fallback_reason'];

            $recommendation['display_reason'] = $reason;

            return $recommendation;
        });
    }

    private function cacheKey(Collection $recommendations, array $userSummary, string $placement): string
    {
        $payload = [
            'placement' => $placement,
            'model' => config('recommendations.gemini.model', 'gemini-2.5-flash'),
            'user_summary' => $userSummary,
            'recommendations' => $recommendations->map(fn (array $recommendation) => [
                'book_id' => $recommendation['book']->id,
                'reason_tags' => $recommendation['reason_tags'],
                'updated_at' => optional($recommendation['book']->updated_at)->timestamp,
            ])->values()->all(),
        ];

        return 'recommendation-explanations:'.md5(json_encode($payload));
    }
}
