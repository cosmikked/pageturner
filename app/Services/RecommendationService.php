<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookViewHistory;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use Illuminate\Support\Collection;

class RecommendationService
{
    public function forUser(User $user, int $limit = 6): Collection
    {
        $signals = $this->buildUserSignals($user);
        $excludeIds = $signals['purchased_book_ids'];

        $candidates = $this->baseCandidateQuery($excludeIds)->get();
        $recommendations = $this->scoreCandidates($candidates, $signals, null, $limit);

        if ($recommendations->isNotEmpty()) {
            return $recommendations;
        }

        return $this->fallbackRecommendations($excludeIds, $limit);
    }

    public function forBook(Book $book, ?User $user = null, int $limit = 4): Collection
    {
        $signals = $user ? $this->buildUserSignals($user) : $this->emptySignals();
        $excludeIds = [$book->id];

        $candidates = $this->baseCandidateQuery($excludeIds)->get();
        $recommendations = $this->scoreCandidates($candidates, $signals, $book, $limit);

        if ($recommendations->isNotEmpty()) {
            return $recommendations;
        }

        return $this->fallbackRecommendations($excludeIds, $limit, $book);
    }

    public function hasMeaningfulHistory(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $user->bookViewHistories()->exists()
            || $user->orders()->where('status', '!=', 'cancelled')->exists()
            || $user->reviews()->exists();
    }

    public function summarizeUserInterests(?User $user): array
    {
        if (! $user) {
            return [
                'top_viewed_categories' => [],
                'top_purchased_categories' => [],
                'liked_authors' => [],
            ];
        }

        $signals = $this->buildUserSignals($user);

        return [
            'top_viewed_categories' => $this->topKeys($signals['viewed_categories']),
            'top_purchased_categories' => $this->topKeys($signals['purchased_categories']),
            'liked_authors' => $this->topKeys($signals['liked_authors']),
        ];
    }

    private function emptySignals(): array
    {
        return [
            'viewed_categories' => [],
            'purchased_categories' => [],
            'reviewed_categories' => [],
            'viewed_authors' => [],
            'purchased_authors' => [],
            'liked_authors' => [],
            'purchased_book_ids' => [],
        ];
    }

    private function buildUserSignals(User $user): array
    {
        $signals = $this->emptySignals();

        $views = BookViewHistory::query()
            ->where('user_id', $user->id)
            ->with('book:id,category_id,author')
            ->latest('viewed_at')
            ->limit(30)
            ->get();

        foreach ($views as $index => $view) {
            if (! $view->book) {
                continue;
            }

            $weight = max(1, 6 - (int) floor($index / 5));

            $this->addWeight($signals['viewed_categories'], (string) $view->book->category_id, $weight);
            $this->addWeight($signals['viewed_authors'], $view->book->author, max(1, $weight - 1));
        }

        $purchases = OrderItem::query()
            ->whereHas('order', function ($query) use ($user) {
                $query->where('customer_id', $user->id)
                    ->where('status', '!=', 'cancelled');
            })
            ->with('book:id,category_id,author')
            ->get();

        foreach ($purchases as $item) {
            if (! $item->book) {
                continue;
            }

            $weight = max(2, (int) $item->quantity * 2);

            $signals['purchased_book_ids'][] = $item->book_id;
            $this->addWeight($signals['purchased_categories'], (string) $item->book->category_id, $weight);
            $this->addWeight($signals['purchased_authors'], $item->book->author, $weight);
        }

        $reviews = Review::query()
            ->where('customer_id', $user->id)
            ->where('rating', '>=', 4)
            ->with('book:id,category_id,author')
            ->get();

        foreach ($reviews as $review) {
            if (! $review->book) {
                continue;
            }

            $weight = (int) $review->rating + 1;

            $this->addWeight($signals['reviewed_categories'], (string) $review->book->category_id, $weight);
            $this->addWeight($signals['liked_authors'], $review->book->author, $weight);
        }

        $signals['purchased_book_ids'] = array_values(array_unique($signals['purchased_book_ids']));

        return $signals;
    }

    private function baseCandidateQuery(array $excludeIds = [])
    {
        return Book::query()
            ->with('category')
            ->where('stock_quantity', '>', 0)
            ->when(! empty($excludeIds), fn ($query) => $query->whereNotIn('id', $excludeIds));
    }

    private function scoreCandidates(Collection $books, array $signals, ?Book $contextBook, int $limit): Collection
    {
        $popularity = $this->popularityScores();

        return $books
            ->map(function (Book $candidate) use ($signals, $contextBook, $popularity) {
                $score = 0.0;
                $reasonTags = [];
                $categoryId = (string) $candidate->category_id;
                $author = $candidate->author;

                $viewedCategoryWeight = $signals['viewed_categories'][$categoryId] ?? 0;
                if ($viewedCategoryWeight > 0) {
                    $score += $viewedCategoryWeight * 1.8;
                    $reasonTags['viewed_category'] = true;
                }

                $purchasedCategoryWeight = $signals['purchased_categories'][$categoryId] ?? 0;
                if ($purchasedCategoryWeight > 0) {
                    $score += $purchasedCategoryWeight * 2.4;
                    $reasonTags['purchased_category'] = true;
                }

                $reviewedCategoryWeight = $signals['reviewed_categories'][$categoryId] ?? 0;
                if ($reviewedCategoryWeight > 0) {
                    $score += $reviewedCategoryWeight * 2.2;
                    $reasonTags['liked_category'] = true;
                }

                $viewedAuthorWeight = $signals['viewed_authors'][$author] ?? 0;
                if ($viewedAuthorWeight > 0) {
                    $score += $viewedAuthorWeight * 1.4;
                    $reasonTags['viewed_author'] = true;
                }

                $purchasedAuthorWeight = $signals['purchased_authors'][$author] ?? 0;
                if ($purchasedAuthorWeight > 0) {
                    $score += $purchasedAuthorWeight * 2.0;
                    $reasonTags['purchased_author'] = true;
                }

                $likedAuthorWeight = $signals['liked_authors'][$author] ?? 0;
                if ($likedAuthorWeight > 0) {
                    $score += $likedAuthorWeight * 2.2;
                    $reasonTags['liked_author'] = true;
                }

                if ($contextBook && $candidate->category_id === $contextBook->category_id) {
                    $score += 10;
                    $reasonTags['same_category'] = true;
                }

                if ($contextBook && $candidate->author === $contextBook->author) {
                    $score += 14;
                    $reasonTags['same_author'] = true;
                }

                $rating = (float) ($candidate->average_rating ?? 0);
                if ($rating > 0) {
                    $score += $rating * 1.6;

                    if ($rating >= 4) {
                        $reasonTags['high_rating'] = true;
                    }
                }

                $popularityScore = (int) ($popularity[$candidate->id] ?? 0);
                if ($popularityScore > 0) {
                    $score += min(12, sqrt($popularityScore) * 2.5);
                    $reasonTags['popular_now'] = true;
                }

                return [
                    'book' => $candidate,
                    'score' => round($score, 2),
                    'reason_tags' => array_keys($reasonTags),
                    'fallback_reason' => $this->fallbackReason($candidate, array_keys($reasonTags)),
                ];
            })
            ->filter(fn (array $recommendation) => $recommendation['score'] > 0)
            ->sortByDesc('score')
            ->values()
            ->take($limit);
    }

    private function fallbackRecommendations(array $excludeIds, int $limit, ?Book $contextBook = null): Collection
    {
        $popularity = $this->popularityScores();

        return $this->baseCandidateQuery($excludeIds)
            ->get()
            ->sortByDesc(function (Book $book) use ($popularity, $contextBook) {
                $score = ((float) $book->average_rating * 2) + ($popularity[$book->id] ?? 0);

                if ($contextBook && $book->category_id === $contextBook->category_id) {
                    $score += 10;
                }

                if ($contextBook && $book->author === $contextBook->author) {
                    $score += 12;
                }

                return $score;
            })
            ->values()
            ->take($limit)
            ->map(function (Book $book) use ($contextBook) {
                $reasonTags = $contextBook
                    ? ['same_category', 'high_rating']
                    : ['popular_now', 'high_rating'];

                if ($contextBook && $book->author === $contextBook->author) {
                    $reasonTags = ['same_author', 'high_rating'];
                }

                return [
                    'book' => $book,
                    'score' => 0.0,
                    'reason_tags' => $reasonTags,
                    'fallback_reason' => $this->fallbackReason($book, $reasonTags),
                ];
            });
    }

    private function popularityScores(): array
    {
        return OrderItem::query()
            ->selectRaw('book_id, SUM(quantity) as popularity_score')
            ->whereHas('order', function ($query) {
                $query->whereIn('status', ['pending', 'processing', 'shipped', 'completed']);
            })
            ->groupBy('book_id')
            ->pluck('popularity_score', 'book_id')
            ->map(fn ($value) => (int) $value)
            ->all();
    }

    private function fallbackReason(Book $book, array $tags): string
    {
        if (in_array('same_author', $tags, true)) {
            return "Recommended because it is another {$book->author} title.";
        }

        if (in_array('purchased_author', $tags, true) || in_array('liked_author', $tags, true)) {
            return "Recommended because you seem to enjoy books by {$book->author}.";
        }

        if ($book->category?->name && in_array('purchased_category', $tags, true)) {
            return "Recommended because it matches the {$book->category->name} books you buy.";
        }

        if ($book->category?->name && in_array('viewed_category', $tags, true)) {
            return "Recommended because you often browse {$book->category->name} books.";
        }

        if ($book->category?->name && in_array('same_category', $tags, true)) {
            return "Recommended because it is similar to this {$book->category->name} title.";
        }

        if (in_array('high_rating', $tags, true)) {
            return 'Recommended because readers rate it highly.';
        }

        return 'Popular with readers right now.';
    }

    private function addWeight(array &$bucket, ?string $key, int|float $weight): void
    {
        if (! filled($key)) {
            return;
        }

        $bucket[$key] = ($bucket[$key] ?? 0) + $weight;
    }

    private function topKeys(array $weightedValues, int $limit = 3): array
    {
        arsort($weightedValues);

        return array_values(array_slice(array_keys($weightedValues), 0, $limit));
    }
}
