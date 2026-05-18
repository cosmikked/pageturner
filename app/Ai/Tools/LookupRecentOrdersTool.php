<?php

namespace App\Ai\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupRecentOrdersTool implements Tool
{
    public function __construct(protected ?User $user) {}

    public function description(): Stringable|string
    {
        return 'Get the signed-in customer\'s recent orders, including reference numbers, statuses, totals, and dates.';
    }

    public function handle(Request $request): Stringable|string
    {
        if (! $this->user) {
            return 'Order lookup requires the customer to sign in first.';
        }

        $limit = max(1, min(5, (int) $request->integer('limit', 3)));

        $orders = $this->user->orders()
            ->with('orderItems.book')
            ->latest()
            ->limit($limit)
            ->get();

        if ($orders->isEmpty()) {
            return 'This customer has no orders yet.';
        }

        return $orders->map(function ($order) {
            $items = $order->orderItems
                ->take(3)
                ->map(fn ($item) => $item->book?->title)
                ->filter()
                ->values()
                ->all();

            return [
                'reference_number' => $order->reference_number,
                'status' => $order->status,
                'total_amount' => (float) $order->total_amount,
                'item_count' => (int) $order->item_count,
                'created_at' => optional($order->created_at)?->toDateString(),
                'sample_items' => $items,
            ];
        })->toJson(JSON_PRETTY_PRINT);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'limit' => $schema->integer()->required(),
        ];
    }
}
