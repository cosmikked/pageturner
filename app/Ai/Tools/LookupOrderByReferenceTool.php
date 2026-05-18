<?php

namespace App\Ai\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

class LookupOrderByReferenceTool implements Tool
{
    public function __construct(protected ?User $user) {}

    public function description(): Stringable|string
    {
        return 'Get one signed-in customer order by reference number, including status, address summary, and ordered books.';
    }

    public function handle(Request $request): Stringable|string
    {
        if (! $this->user) {
            return 'Order-specific support requires the customer to sign in first.';
        }

        $referenceNumber = trim((string) $request->string('reference_number'));

        if ($referenceNumber === '') {
            return 'A reference number is required for this lookup.';
        }

        $order = $this->user->orders()
            ->with('orderItems.book')
            ->where('reference_number', $referenceNumber)
            ->first();

        if (! $order) {
            return 'No order was found for that reference number under this customer account.';
        }

        return json_encode([
            'reference_number' => $order->reference_number,
            'status' => $order->status,
            'status_label' => $order->getStatusLabel(),
            'total_amount' => (float) $order->total_amount,
            'item_count' => (int) $order->item_count,
            'created_at' => optional($order->created_at)?->toDateString(),
            'shipping_address' => $order->getFullAddress(),
            'items' => $order->orderItems->map(fn ($item) => [
                'title' => $item->book?->title,
                'quantity' => (int) $item->quantity,
                'unit_price' => (float) $item->unit_price,
            ])->values()->all(),
        ], JSON_PRETTY_PRINT);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'reference_number' => $schema->string()->required(),
        ];
    }
}
