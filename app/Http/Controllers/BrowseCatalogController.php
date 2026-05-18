<?php

namespace App\Http\Controllers;

use App\Models\BookViewHistory;
use App\Models\Book;
use App\Models\Category;
use App\Services\AiRecommendationExplanationService;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

class BrowseCatalogController extends Controller
{
    public function landing()
    {
        $featuredBooks = Book::query()
            ->with('category')
            ->withAvg('reviews', 'rating')
            ->latest()
            ->take(4)
            ->get();

        $featuredBooksPayload = $featuredBooks->values()->map(function ($book, $index) {
            $discount = in_array($index, [0, 3], true) ? 20 : 0;
            $price = (float) $book->price;

            return [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'price' => $price,
                'old_price' => $discount > 0 ? round($price * (1 + ($discount / 100)), 2) : null,
                'discount' => $discount,
                'stock_quantity' => $book->stock_quantity,
                'average_rating' => (float) ($book->reviews_avg_rating ?? 0),
                'reviews_count' => $book->reviews()->count(),
                'cover_image_url' => $book->cover_image_url ?: 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?auto=format&fit=crop&w=700&q=80',
                'category_name' => strtoupper($book->category?->name ?? 'General'),
            ];
        })->all();

        $categories = Category::query()
            ->withCount('books')
            ->latest()
            ->take(6)
            ->get();

        $heroImage = 'https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&w=2000&q=80';

        return view('welcome', compact('featuredBooksPayload', 'categories', 'heroImage'));
    }

    public function showAllCategories()
    {
        $categories = Category::withCount('books')->get();
        return view('catalog.categories.index', compact('categories'));
    }

    public function showAllBooks(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|integer|exists:categories,id',
            'search' => 'nullable|string|max:255',
            'rating' => 'nullable|in:2,3,4',
            'sort' => 'nullable|in:price_asc,price_desc,rating_desc,newest,alphabetical',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $limit = $validated['limit'] ?? 16;
        $books = Book::query()
            ->when($validated['category_id'] ?? null, fn($q) => $q->where('category_id', $validated['category_id']))
            ->when($validated['search'] ?? null, fn($q) => $q->where('title', 'LIKE', "%{$validated['search']}%")->orWhere('author', 'LIKE', "%{$validated['search']}%"))
            ->when($validated['rating'] ?? null, fn($q) => $q->where('average_rating', '>=', $validated['rating']))
            ->when($validated['sort'] ?? null, fn($q) => match($validated['sort']) {
                'price_asc' => $q->orderBy('price'),
                'price_desc' => $q->orderBy('price', 'desc'),
                'rating_desc' => $q->orderBy('average_rating', 'desc'),
                'newest' => $q->latest(),
                'alphabetical' => $q->orderBy('title'),
            })
            ->paginate($limit);

        $categories = Category::all();

        return view('catalog.books.index', compact('books', 'categories'));
    }

    public function show(
        Book $book,
        RecommendationService $recommendationService,
        AiRecommendationExplanationService $aiRecommendationExplanationService
    ) {
        $book->load('category', 'reviews');

        if (auth()->check() && ! auth()->user()->isAdmin()) {
            BookViewHistory::create([
                'user_id' => auth()->id(),
                'book_id' => $book->id,
                'viewed_at' => now(),
                'metadata' => [
                    'source' => 'book_details',
                ],
            ]);
        }

        $relatedRecommendations = $recommendationService->forBook(
            $book,
            auth()->check() && ! auth()->user()->isAdmin() ? auth()->user() : null,
            4
        );

        $relatedRecommendations = $aiRecommendationExplanationService->attachExplanations(
            $relatedRecommendations,
            auth()->check() && ! auth()->user()->isAdmin()
                ? $recommendationService->summarizeUserInterests(auth()->user())
                : [],
            'book-page'
        );

        return view('catalog.books.show', compact('book', 'relatedRecommendations'));
    }
}
