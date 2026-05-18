<?php

use App\Ai\CustomerSupportAgent;
use App\Ai\Tools\LookupRecentOrdersTool;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Book;
use Laravel\Ai\Exceptions\RateLimitedException;

it('returns a gemini-backed support response for signed-in customers', function () {
    config([
        'support-chat.enabled' => true,
        'ai.providers.gemini.key' => 'test-key',
    ]);

    CustomerSupportAgent::fake([
        [
            'reply' => 'Your latest order is currently shipped.',
            'suggestions' => [
                'Show me my recent orders',
                'How do I cancel an order?',
            ],
        ],
    ])->preventStrayPrompts();

    $user = User::factory()->customer()->create();

    $response = $this->actingAs($user)
        ->postJson(route('support.chat.store'), [
            'message' => 'Where is my latest order?',
        ]);

    $response
        ->assertOk()
        ->assertJson([
            'reply' => 'Your latest order is currently shipped.',
            'suggestions' => [
                'Show me my recent orders',
                'How do I cancel an order?',
            ],
        ]);

    CustomerSupportAgent::assertPrompted(fn ($prompt) => str_contains($prompt->prompt, 'Where is my latest order?'));
});

it('falls back gracefully when support chat is disabled', function () {
    config([
        'support-chat.enabled' => false,
        'ai.providers.gemini.key' => 'test-key',
    ]);

    CustomerSupportAgent::fake()->preventStrayPrompts();

    $response = $this->postJson(route('support.chat.store'), [
        'message' => 'How does checkout work?',
    ]);

    $response
        ->assertOk()
        ->assertJsonPath('suggestions.0', 'Show me mystery books');

    CustomerSupportAgent::assertNeverPrompted();
});

it('clears the support chat session history', function () {
    session([
        'support_chat_history' => [
            ['role' => 'user', 'content' => 'Hello'],
            ['role' => 'assistant', 'content' => 'Hi there'],
        ],
    ]);

    $this->deleteJson(route('support.chat.reset'))
        ->assertOk()
        ->assertJsonPath('message', 'Support chat history cleared.');

    expect(session('support_chat_history'))->toBeNull();
});

it('lookup recent orders tool requires sign in', function () {
    $tool = new LookupRecentOrdersTool(null);

    expect((string) $tool->handle(new \Laravel\Ai\Tools\Request(['limit' => 2])))
        ->toBe('Order lookup requires the customer to sign in first.');
});

it('lookup recent orders tool returns customer-only orders', function () {
    $user = User::factory()->customer()->create();
    $book = Book::factory()->create();
    $order = Order::factory()->create([
        'customer_id' => $user->id,
        'status' => 'shipped',
        'reference_number' => 'ORD-TEST-1001',
        'item_count' => 1,
    ]);

    OrderItem::create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'quantity' => 1,
        'unit_price' => $book->price,
    ]);

    $tool = new LookupRecentOrdersTool($user);
    $payload = json_decode((string) $tool->handle(new \Laravel\Ai\Tools\Request(['limit' => 2])), true);

    expect($payload)->toBeArray();
    expect($payload[0]['reference_number'])->toBe('ORD-TEST-1001');
    expect($payload[0]['status'])->toBe('shipped');
});

it('extracts the final json payload when gemini returns mixed text and json', function () {
    config([
        'support-chat.enabled' => true,
        'ai.providers.gemini.key' => 'test-key',
    ]);

    CustomerSupportAgent::fake([
        "Your recent orders include:\n* Order SDINHQXYWMDM: processing\n\n{\"reply\":\"Your recent orders include: Order SDINHQXYWMDM is processing.\",\"suggestions\":[\"Can I cancel this order?\",\"Show me my recent orders\"]}",
    ])->preventStrayPrompts();

    $user = User::factory()->customer()->create();

    $response = $this->actingAs($user)
        ->postJson(route('support.chat.store'), [
            'message' => 'What are my recent orders?',
        ]);

    $response
        ->assertOk()
        ->assertJson([
            'reply' => 'Your recent orders include: Order SDINHQXYWMDM is processing.',
            'suggestions' => [
                'Can I cancel this order?',
                'Show me my recent orders',
            ],
        ]);
});

it('converts markdown bullet lists into numbered reply lines', function () {
    config([
        'support-chat.enabled' => true,
        'ai.providers.gemini.key' => 'test-key',
    ]);

    CustomerSupportAgent::fake([
        [
            'reply' => "Your recent orders include:\n* Order AAA: processing\n* Order BBB: delivered",
            'suggestions' => [
                'Show me my recent orders',
                'Can I cancel an order?',
            ],
        ],
    ])->preventStrayPrompts();

    $user = User::factory()->customer()->create();

    $response = $this->actingAs($user)
        ->postJson(route('support.chat.store'), [
            'message' => 'List my orders',
        ]);

    $response
        ->assertOk()
        ->assertJsonPath('reply', "Your recent orders include:\n1. Order AAA: processing\n2. Order BBB: delivered");
});

it('returns a clear message when gemini rate limits the support chat', function () {
    config([
        'support-chat.enabled' => true,
        'ai.providers.gemini.key' => 'test-key',
    ]);

    CustomerSupportAgent::fake([
        fn () => throw RateLimitedException::forProvider('gemini'),
    ])->preventStrayPrompts();

    $user = User::factory()->customer()->create();

    $response = $this->actingAs($user)
        ->postJson(route('support.chat.store'), [
            'message' => 'Where is my order?',
        ]);

    $response
        ->assertOk()
        ->assertJsonPath('reply', 'Support chat is temporarily busy right now. Please wait a moment and try again.');
});
