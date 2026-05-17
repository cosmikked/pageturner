<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->reference_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; }
        h1 { font-size: 24px; margin-bottom: 4px; }
        h2 { font-size: 16px; margin: 20px 0 10px; }
        p { margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 8px; text-align: left; }
        th { background: #f3f4f6; }
        .muted { color: #6b7280; }
        .totals { margin-top: 18px; width: 280px; margin-left: auto; }
        .totals td { border: none; padding: 4px 0; }
        .totals .total { font-weight: bold; border-top: 1px solid #d1d5db; padding-top: 8px; }
    </style>
</head>
<body>
    <h1>PageTurner Invoice</h1>
    <p class="muted">Generated {{ $generatedAt->format('F j, Y g:i A') }}</p>

    <table style="margin-top: 18px;">
        <tr>
            <td>
                <strong>Order Reference</strong><br>
                {{ $order->reference_number }}<br><br>
                <strong>Order Date</strong><br>
                {{ $order->created_at->format('F j, Y') }}<br><br>
                <strong>Status</strong><br>
                {{ ucfirst($order->status) }}
            </td>
            <td>
                <strong>Customer</strong><br>
                {{ $order->customer->name }}<br>
                {{ $order->customer->email }}<br><br>
                <strong>Shipping Address</strong><br>
                {{ $order->street }}<br>
                {{ $order->baranggay }}<br>
                {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}
            </td>
        </tr>
    </table>

    <h2>Items</h2>
    <table>
        <thead>
            <tr>
                <th>Book</th>
                <th>Author</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Line Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->orderItems as $item)
                <tr>
                    <td>{{ $item->book->title }}</td>
                    <td>{{ $item->book->author }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>₱{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td>₱{{ number_format((float) ($item->unit_price * $item->quantity), 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td style="text-align: right;">₱{{ number_format($totals['subtotal'], 2) }}</td>
        </tr>
        <tr>
            <td>Shipping Fee</td>
            <td style="text-align: right;">₱{{ number_format($totals['shipping_fee'], 2) }}</td>
        </tr>
        <tr>
            <td class="total">Grand Total</td>
            <td class="total" style="text-align: right;">₱{{ number_format($totals['total'], 2) }}</td>
        </tr>
    </table>
</body>
</html>
