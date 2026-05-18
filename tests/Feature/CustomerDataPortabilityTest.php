<?php

use App\Models\Book;
use App\Models\BookViewHistory;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\User;
use App\Services\CustomerDataPortabilityService;
use App\Services\OrderExportService;
use Illuminate\Support\Facades\Storage;

function createCustomerOrderWithBook(
    User $user,
    ?Book $book = null,
    string $status = 'completed',
    string $createdAt = '2026-05-18 10:00:00'
): array {
    $book ??= Book::factory()->create([
        'category_id' => Category::factory()->create()->id,
        'title' => 'Portable Testing Book',
        'author' => 'Plan Runner',
        'isbn' => '9781234567897',
        'price' => 200.00,
    ]);

    $order = Order::factory()->create([
        'customer_id' => $user->id,
        'status' => $status,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
        'item_count' => 1,
        'total_amount' => 350.00,
        'reference_number' => 'ORD-PORT-'.strtoupper(fake()->bothify('##??##')),
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'quantity' => 1,
        'unit_price' => 200.00,
    ]);

    return [$order->fresh(), $book->fresh()];
}

it('shows data portability in the profile dropdown and on its dedicated page', function () {
    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)
        ->get(route('customer.exports.index'))
        ->assertOk()
        ->assertSee('Data Portability')
        ->assertSee('Export My Data')
        ->assertSee('Export Order History')
        ->assertSee('Export Reading History');

    $this->actingAs($customer)
        ->get(route('home'))
        ->assertSee('Data Portability');
});

it('blocks admins from customer portability routes and redirects guests to login', function () {
    $admin = User::factory()->admin()->create();

    $this->post(route('customer.exports.personal-data.store'))
        ->assertRedirect(route('login'));

    $this->actingAs($admin)
        ->post(route('customer.exports.personal-data.store'))
        ->assertForbidden();
});

it('exports personal data as json for the authenticated customer only', function () {
    Storage::fake('local');

    $customer = User::factory()->customer()->create([
        'name' => 'Alice Reader',
        'email' => 'alice.reader@example.com',
    ]);
    $otherCustomer = User::factory()->customer()->create();

    [$order, $book] = createCustomerOrderWithBook($customer);
    createCustomerOrderWithBook($otherCustomer, $book, createdAt: '2026-05-18 11:00:00');

    Review::factory()->create([
        'customer_id' => $customer->id,
        'book_id' => $book->id,
        'rating' => 5,
        'comment' => 'A very portable export test.',
    ]);

    BookViewHistory::create([
        'user_id' => $customer->id,
        'book_id' => $book->id,
        'viewed_at' => now(),
        'metadata' => ['source' => 'test'],
    ]);

    $response = $this->actingAs($customer)
        ->post(route('customer.exports.personal-data.store'));

    $response->assertOk()->assertDownload();

    $content = file_get_contents($response->baseResponse->getFile()->getPathname());
    $payload = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

    expect($payload['user']['email'])->toBe('alice.reader@example.com')
        ->and($payload['orders'])->toHaveCount(1)
        ->and($payload['orders'][0]['reference_number'])->toBe($order->reference_number)
        ->and(json_encode($payload))->not->toContain($otherCustomer->email);
});

it('excludes secrets from personal data exports', function () {
    Storage::fake('local');

    $customer = User::factory()->customer()->create([
        'remember_token' => 'remember-me-token',
    ]);

    $response = $this->actingAs($customer)
        ->post(route('customer.exports.personal-data.store'));

    $response->assertOk()->assertDownload();

    $content = file_get_contents($response->baseResponse->getFile()->getPathname());

    expect($content)->not->toContain('password')
        ->and($content)->not->toContain('remember_token')
        ->and($content)->not->toContain('two_factor_secret')
        ->and($content)->not->toContain('two_factor_recovery_codes');
});

it('exports order history from the dashboard in csv xlsx and pdf formats', function () {
    Storage::fake('local');

    $customer = User::factory()->customer()->create();
    createCustomerOrderWithBook($customer);

    foreach (['csv', 'xlsx', 'pdf'] as $format) {
        $response = $this->actingAs($customer)->post(route('customer.exports.order-history.store'), [
            'format' => $format,
        ]);

        $response->assertOk()->assertDownload();
    }
});

it('exports reading history only for the authenticated customer', function () {
    Storage::fake('local');

    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();

    [, $book] = createCustomerOrderWithBook($customer);
    $otherBook = Book::factory()->create([
        'category_id' => Category::factory()->create()->id,
        'title' => 'Other Customer Book',
    ]);
    createCustomerOrderWithBook($otherCustomer, $otherBook);

    BookViewHistory::create([
        'user_id' => $customer->id,
        'book_id' => $book->id,
        'viewed_at' => now()->subHour(),
        'metadata' => ['source' => 'test'],
    ]);
    BookViewHistory::create([
        'user_id' => $otherCustomer->id,
        'book_id' => $otherBook->id,
        'viewed_at' => now(),
        'metadata' => ['source' => 'test'],
    ]);

    Review::factory()->create([
        'customer_id' => $customer->id,
        'book_id' => $book->id,
        'rating' => 4,
        'comment' => 'Included review',
    ]);

    $response = $this->actingAs($customer)->post(route('customer.exports.reading-history.store'), [
        'format' => 'csv',
        'activity_types' => ['viewed', 'purchased', 'reviewed'],
    ]);

    $response->assertOk()->assertDownload();

    $content = file_get_contents($response->baseResponse->getFile()->getPathname());

    expect($content)->toContain('Viewed')
        ->and($content)->toContain('Purchased')
        ->and($content)->toContain('Reviewed')
        ->and($content)->not->toContain('Other Customer Book');
});

it('tracks authenticated customer book views and skips guests', function () {
    $customer = User::factory()->customer()->create();
    $book = Book::factory()->create([
        'category_id' => Category::factory()->create()->id,
    ]);

    $this->get(route('books.show', $book))->assertOk();
    expect(BookViewHistory::count())->toBe(0);

    $this->actingAs($customer)
        ->get(route('books.show', $book))
        ->assertOk();

    expect(BookViewHistory::query()
        ->where('user_id', $customer->id)
        ->where('book_id', $book->id)
        ->exists())->toBeTrue();
});

it('shows recent exports and limits downloads to the owning customer', function () {
    Storage::fake('local');

    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();

    $exportResponse = $this->actingAs($customer)
        ->post(route('customer.exports.personal-data.store'));

    $exportResponse->assertOk()->assertDownload();

    $exportLog = ExportLog::latest()->first();

    $this->actingAs($customer)
        ->get(route('customer.exports.index'))
        ->assertOk()
        ->assertSee('Personal Data')
        ->assertSee('Download');

    $this->actingAs($otherCustomer)
        ->get(route('customer.exports.download', $exportLog))
        ->assertNotFound();
});
