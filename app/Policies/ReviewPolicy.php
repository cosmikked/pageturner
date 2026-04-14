<?php

namespace App\Policies;

use App\Models\Book;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReviewPolicy
{
    public function before(User $user, string $ability) {
        if($user->isAdmin() && !in_array($ability, ['create', 'update'])) {
            return true;
        }
        return null;
    }

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Review $review): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user, Book $book): bool
    {
        // Customer must have purchased this book before (excluding cancelled orders).
        $hasPurchasedBook = $user->orders()
            ->where('status', '!=', 'cancelled')
            ->whereHas('orderItems', fn($q) => $q->where('book_id', $book->id))
            ->exists();

        if (!$hasPurchasedBook) {
            return false;
        }

        // Check if user has already reviewed this book
        $hasAlreadyReviewed = Review::where('customer_id', $user->id)
            ->where('book_id', $book->id)
            ->exists();

        return !$hasAlreadyReviewed;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Review $review): bool
    {
        return $user->id === $review->customer_id;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Review $review): bool
    {
        return $user->id === $review->customer_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Review $review): bool
    {
        return false;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Review $review): bool
    {
        return false;
    }
}
