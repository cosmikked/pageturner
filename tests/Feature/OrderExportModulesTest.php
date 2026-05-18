<?php

use App\Enums\OperationalLogStatus;
use App\Mail\DailySalesReportMail;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Services\OrderExportService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function createOrderForUser(User $user, string $status = 'completed', string $createdAt = '2026-05-16 10:00:00'): Order
{
    $order = Order::factory()->create([
        'customer_id' => $user->id,
        'status' => $status,
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
        'item_count' => 2,
        'total_amount' => 550.00,
        'reference_number' => 'ORD-'.strtoupper(fake()->bothify('??##??##')),
    ]);

    $book = Book::factory()->create([
        'category_id' => Category::factory()->create()->id,
        'price' => 200.00,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'quantity' => 2,
        'unit_price' => 200.00,
    ]);

    return $order->fresh();
}

it('blocks non admins from admin order export routes', function () {
    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)->post(route('admin.orders.export.store'), [])->assertNotFound();
    $this->actingAs($customer)->get(route('admin.reports.index'))->assertNotFound();
});

it('exports admin orders as csv and logs the download', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();
    createOrderForUser($customer, 'completed');

    $response = $this->actingAs($admin)->post(route('admin.orders.export.store'), [
        'format' => 'csv',
        'status' => 'completed',
        'customer_id' => $customer->id,
        'columns' => ['reference_number', 'customer_name', 'total_amount'],
    ]);

    $response->assertOk()->assertDownload();

    $exportLog = ExportLog::latest()->first();
    expect($exportLog->export_type)->toBe(OrderExportService::ADMIN_ORDER_EXPORT)
        ->and($exportLog->status)->toBe(OperationalLogStatus::Completed)
        ->and($exportLog->downloaded_at)->not->toBeNull()
        ->and($exportLog->selected_columns)->toBe(['reference_number', 'customer_name', 'total_amount']);
});

it('exports admin orders as pdf', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();
    createOrderForUser($customer, 'completed');

    $response = $this->actingAs($admin)->post(route('admin.orders.export.store'), [
        'format' => 'pdf',
        'columns' => ['reference_number', 'customer_name', 'total_amount'],
    ]);

    $response->assertOk()->assertDownload();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

it('allows customers to download invoices for their own orders only', function () {
    Storage::fake('local');

    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();
    $order = createOrderForUser($customer, 'completed');

    $this->actingAs($otherCustomer)
        ->get(route('orders.invoice', $order))
        ->assertForbidden();

    $response = $this->actingAs($customer)
        ->get(route('orders.invoice', $order));

    $response->assertOk()->assertDownload();

    $exportLog = ExportLog::latest()->first();
    expect($exportLog->export_type)->toBe(OrderExportService::CUSTOMER_ORDER_INVOICE)
        ->and($exportLog->user_id)->toBe($customer->id);
});

it('exports only the authenticated customers order history', function () {
    Storage::fake('local');

    $customer = User::factory()->customer()->create();
    $otherCustomer = User::factory()->customer()->create();

    createOrderForUser($customer, 'completed', '2026-05-15 09:00:00');
    createOrderForUser($otherCustomer, 'completed', '2026-05-15 11:00:00');

    $response = $this->actingAs($customer)->post(route('orders.history.export'), [
        'format' => 'csv',
        'status' => 'completed',
        'columns' => ['reference_number', 'status', 'total_amount'],
    ]);

    $response->assertOk()->assertDownload();

    $exportLog = ExportLog::latest()->first();
    expect($exportLog->export_type)->toBe(OrderExportService::CUSTOMER_ORDER_HISTORY_EXPORT)
        ->and($exportLog->record_count)->toBe(1);
});

it('exports revenue summaries using completed orders only', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();

    createOrderForUser($customer, 'completed', '2026-05-15 09:00:00');
    createOrderForUser($customer, 'cancelled', '2026-05-15 12:00:00');

    $response = $this->actingAs($admin)->post(route('admin.reports.revenue-summary.export'), [
        'format' => 'csv',
        'date_from' => '2026-05-15',
        'date_to' => '2026-05-15',
    ]);

    $response->assertOk()->assertDownload();

    $content = file_get_contents($response->baseResponse->getFile()->getPathname());
    expect($content)->toContain('Completed Orders')
        ->and($content)->toContain('2026-05-15')
        ->and($content)->toContain('1');
});

it('sends the scheduled daily sales report to admins and logs the run', function () {
    Storage::fake('local');
    Mail::fake();

    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();
    createOrderForUser($customer, 'completed', now()->subDay()->setTime(9, 0)->toDateTimeString());

    Artisan::call('reports:send-daily-sales');

    Mail::assertSent(DailySalesReportMail::class, fn (DailySalesReportMail $mail) => $mail->hasTo($admin->email));

    $exportLog = ExportLog::query()
        ->where('export_type', OrderExportService::SCHEDULED_DAILY_SALES_REPORT)
        ->latest()
        ->first();
    $task = ScheduledTask::query()
        ->where('task_key', 'daily_sales_report')
        ->latest()
        ->first();

    expect($exportLog)->not->toBeNull()
        ->and($exportLog->status)->toBe(OperationalLogStatus::Completed)
        ->and($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed);
});
