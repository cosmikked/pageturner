<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class GetStorePoliciesTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Get store policy guidance for cancellation, checkout, shipping, reviews, and account help.';
    }

    public function handle(Request $request): Stringable|string
    {
        $topic = strtolower(trim((string) $request->string('topic')));

        return json_encode(match (true) {
            str_contains($topic, 'cancel') => [
                'topic' => 'cancellation',
                'guidance' => 'Customers can cancel only their own orders from the Orders page while the order is still in a cancellable state.',
                'route' => route('orders.index'),
            ],
            str_contains($topic, 'checkout'), str_contains($topic, 'payment'), str_contains($topic, 'cart') => [
                'topic' => 'checkout',
                'guidance' => 'Customers must be signed in to check out. The cart can be reviewed first, then checkout collects shipping details before placing the order.',
                'cart_url' => route('cart.index'),
                'checkout_url' => route('checkout.index'),
            ],
            str_contains($topic, 'review') => [
                'topic' => 'reviews',
                'guidance' => 'Signed-in customers can leave reviews from a book details page. Review activity is also visible on the customer dashboard.',
                'books_url' => route('books.index'),
                'dashboard_url' => route('customer.dashboard'),
            ],
            str_contains($topic, 'account'), str_contains($topic, 'profile'), str_contains($topic, 'password') => [
                'topic' => 'account',
                'guidance' => 'Profile changes, password updates, and security settings are handled from the profile page.',
                'profile_url' => route('profile.edit'),
            ],
            default => [
                'topic' => 'shipping',
                'guidance' => 'Order progress is shown with statuses like pending, processing, shipped, completed, and cancelled. Customers can view details from the Orders page.',
                'orders_url' => route('orders.index'),
            ],
        }, JSON_PRETTY_PRINT);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'topic' => $schema->string()->required(),
        ];
    }
}
