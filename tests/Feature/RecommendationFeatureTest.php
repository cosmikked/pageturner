<?php

use App\Ai\RecommendationExplanationAgent;
use App\Models\Book;
use App\Models\BookViewHistory;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Support\Facades\Cache;

it('returns personalized recommendations and excludes purchased books', function () {
    $user = User::factory()->customer()->create();
    $fantasy = Category::factory()->create(['name' => 'Fantasy']);
    $science = Category::factory()->create(['name' => 'Science']);

    $purchasedBook = Book::factory()->create([
        'category_id' => $fantasy->id,
        'title' => 'Purchased Fantasy Book',
        'author' => 'A. Writer',
        'stock_quantity' => 12,
        'average_rating' => 4.6,
    ]);

    $recommendedBook = Book::factory()->create([
        'category_id' => $fantasy->id,
        'title' => 'Fresh Fantasy Pick',
        'author' => 'A. Writer',
        'stock_quantity' => 9,
        'average_rating' => 4.8,
    ]);

    Book::factory()->create([
        'category_id' => $science->id,
        'title' => 'Science Title',
        'author' => 'B. Writer',
        'stock_quantity' => 7,
        'average_rating' => 3.4,
    ]);

    $order = Order::factory()->create([
        'customer_id' => $user->id,
        'status' => 'completed',
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'book_id' => $purchasedBook->id,
        'quantity' => 2,
        'unit_price' => $purchasedBook->price,
    ]);

    BookViewHistory::create([
        'user_id' => $user->id,
        'book_id' => $purchasedBook->id,
        'viewed_at' => now(),
    ]);

    Review::factory()->create([
        'customer_id' => $user->id,
        'book_id' => $purchasedBook->id,
        'rating' => 5,
    ]);

    $recommendations = app(RecommendationService::class)->forUser($user, 6);
    $recommendedIds = $recommendations->map(fn (array $recommendation) => $recommendation['book']->id)->all();

    expect($recommendedIds)
        ->toContain($recommendedBook->id)
        ->not->toContain($purchasedBook->id);
});

it('excludes the current book from book page recommendations', function () {
    $fantasy = Category::factory()->create(['name' => 'Fantasy']);
    $currentBook = Book::factory()->create([
        'category_id' => $fantasy->id,
        'title' => 'Current Book',
        'author' => 'Shared Author',
        'stock_quantity' => 8,
        'average_rating' => 4.2,
    ]);

    $relatedBook = Book::factory()->create([
        'category_id' => $fantasy->id,
        'title' => 'Related Book',
        'author' => 'Shared Author',
        'stock_quantity' => 6,
        'average_rating' => 4.7,
    ]);

    Cache::flush();
    config([
        'recommendations.gemini.enabled' => false,
        'ai.providers.gemini.key' => 'test-key',
    ]);

    $response = $this->get(route('books.show', $currentBook));

    $response
        ->assertOk()
        ->assertSee('You May Also Like')
        ->assertSee($relatedBook->title);

    expect(app(RecommendationService::class)->forBook($currentBook)->map(
        fn (array $recommendation) => $recommendation['book']->id
    )->all())->not->toContain($currentBook->id);
});

it('falls back to popular books for cold-start users', function () {
    $coldUser = User::factory()->customer()->create();
    $category = Category::factory()->create(['name' => 'Drama']);
    $otherCustomer = User::factory()->customer()->create();

    $popularBook = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Popular Drama',
        'stock_quantity' => 10,
        'average_rating' => 4.5,
    ]);

    $otherBook = Book::factory()->create([
        'category_id' => $category->id,
        'title' => 'Quiet Drama',
        'stock_quantity' => 10,
        'average_rating' => 3.2,
    ]);

    $order = Order::factory()->create([
        'customer_id' => $otherCustomer->id,
        'status' => 'completed',
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'book_id' => $popularBook->id,
        'quantity' => 5,
        'unit_price' => $popularBook->price,
    ]);

    $recommendations = app(RecommendationService::class)->forUser($coldUser, 3);

    expect(app(RecommendationService::class)->hasMeaningfulHistory($coldUser))->toBeFalse();
    expect($recommendations->first()['book']->id)->toBe($popularBook->id);
    expect($recommendations->map(fn (array $recommendation) => $recommendation['book']->id)->all())
        ->toContain($otherBook->id);
});

it('renders dashboard recommendations without calling gemini when disabled', function () {
    Cache::flush();
    config([
        'recommendations.gemini.enabled' => false,
        'ai.providers.gemini.key' => 'test-key',
    ]);

    $user = User::factory()->customer()->create();
    $fantasy = Category::factory()->create(['name' => 'Fantasy']);

    $viewedBook = Book::factory()->create([
        'category_id' => $fantasy->id,
        'title' => 'Viewed Fantasy',
        'stock_quantity' => 5,
    ]);

    $recommendedBook = Book::factory()->create([
        'category_id' => $fantasy->id,
        'title' => 'Dashboard Recommendation',
        'stock_quantity' => 5,
    ]);

    BookViewHistory::create([
        'user_id' => $user->id,
        'book_id' => $viewedBook->id,
        'viewed_at' => now(),
    ]);

    RecommendationExplanationAgent::fake()->preventStrayPrompts();

    $this->actingAs($user)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee('Recommended for You')
        ->assertSee($recommendedBook->title);

    RecommendationExplanationAgent::assertNeverPrompted();
});

it('falls back to deterministic reasons when gemini returns invalid data', function () {
    Cache::flush();
    config([
        'recommendations.gemini.enabled' => true,
        'ai.providers.gemini.key' => 'test-key',
    ]);

    $user = User::factory()->customer()->create();
    $fantasy = Category::factory()->create(['name' => 'Fantasy']);

    $viewedBook = Book::factory()->create([
        'category_id' => $fantasy->id,
        'title' => 'Viewed Fantasy',
        'author' => 'Known Author',
        'stock_quantity' => 5,
    ]);

    $recommendedBook = Book::factory()->create([
        'category_id' => $fantasy->id,
        'title' => 'Fallback Fantasy Pick',
        'author' => 'Different Author',
        'stock_quantity' => 5,
    ]);

    BookViewHistory::create([
        'user_id' => $user->id,
        'book_id' => $viewedBook->id,
        'viewed_at' => now(),
    ]);

    RecommendationExplanationAgent::fake([
        ['unexpected' => 'shape'],
    ])->preventStrayPrompts();

    $this->actingAs($user)
        ->get(route('customer.dashboard'))
        ->assertOk()
        ->assertSee($recommendedBook->title)
        ->assertSee('Recommended because you often browse Fantasy books.');

    RecommendationExplanationAgent::assertPrompted(fn ($prompt) => str_contains($prompt->prompt, 'Fallback Fantasy Pick'));
});
