<div style="font-family: Arial, sans-serif; color: #111827;">
    <h2 style="margin-bottom: 8px;">Daily Sales Report</h2>
    <p style="margin: 0 0 16px;">Attached is the sales report for {{ $summary['date_label'] }}.</p>
    <p style="margin: 0 0 6px;"><strong>Completed Orders:</strong> {{ $summary['order_count'] }}</p>
    <p style="margin: 0 0 6px;"><strong>Gross Revenue:</strong> ₱{{ $summary['gross_revenue'] }}</p>
    <p style="margin: 0 0 6px;"><strong>Shipping Total:</strong> ₱{{ $summary['shipping_total'] }}</p>
</div>
