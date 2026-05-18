<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\AiRecommendationExplanationService;
use App\Services\RecommendationService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(
        RecommendationService $recommendationService,
        AiRecommendationExplanationService $aiRecommendationExplanationService
    )
    {
        $user = Auth::user();

        // Get user's orders
        $orders = $user->orders()->with('orderItems.book')->get();

        // Count orders by status
        $totalOrders = $orders->count();
        $pendingOrdersCount = $orders->where('status', 'pending')->count();
        $shippedOrdersCount = $orders->where('status', 'shipped')->count();
        $deliveredOrdersCount = $orders->where('status', 'completed')->count();
        $cancelledOrdersCount = $orders->where('status', 'cancelled')->count();

        // Calculate total spent
        $totalSpent = $orders->sum('total_amount');

        // Get distinct books purchased
        $totalBooksPurchased = $orders
            ->flatMap(fn($order) => $order->orderItems->pluck('book_id'))
            ->unique()
            ->count();

        // Get recently purchased books with their order status (last 5 orders)
        $recentBooks = $orders
            ->sortByDesc('created_at')
            ->take(5)
            ->flatMap(function($order) {
                return $order->orderItems->map(function($item) use ($order) {
                    $item->book->order_status = $order->status;
                    return $item->book;
                });
            })
            ->unique('id')
            ->take(5);

        // Count books waiting for review
        $booksWithReviews = $user->reviews()->pluck('book_id')->toArray();
        $booksInOrders = $orders
            ->flatMap(fn($order) => $order->orderItems->pluck('book_id'))
            ->unique()
            ->toArray();
        
        $booksAwaitingReview = count(array_diff($booksInOrders, $booksWithReviews));

        // Get user's reviews
        $userReviews = $user->reviews()->with('book')->orderBy('created_at', 'desc')->get();
        $recommendationLabel = $recommendationService->hasMeaningfulHistory($user)
            ? 'Recommended for You'
            : 'Popular with Readers';
        $recommendedBooks = $recommendationService->forUser($user, 6);
        $recommendedBooks = $aiRecommendationExplanationService->attachExplanations(
            $recommendedBooks,
            $recommendationService->summarizeUserInterests($user),
            'dashboard'
        );

        return view('customer.dashboard', [
            'totalOrders' => $totalOrders,
            'pendingOrdersCount' => $pendingOrdersCount,
            'shippedOrdersCount' => $shippedOrdersCount,
            'deliveredOrdersCount' => $deliveredOrdersCount,
            'cancelledOrdersCount' => $cancelledOrdersCount,
            'totalSpent' => $totalSpent,
            'totalBooksPurchased' => $totalBooksPurchased,
            'booksAwaitingReview' => $booksAwaitingReview,
            'recentBooks' => $recentBooks,
            'userReviews' => $userReviews,
            'recommendationLabel' => $recommendationLabel,
            'recommendedBooks' => $recommendedBooks,
        ]);
    }
}
