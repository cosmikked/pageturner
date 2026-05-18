<?php

use App\Enums\OperationalLogStatus;
use App\Models\Audit;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ScheduledTask;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function makeCompletedOrder(User $user, string $createdAt): Order
{
    $order = Order::factory()->create([
        'customer_id' => $user->id,
        'status' => 'completed',
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
        'item_count' => 1,
        'total_amount' => 200.00,
    ]);

    $book = Book::factory()->create([
        'category_id' => Category::factory()->create()->id,
        'price' => 200.00,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'quantity' => 1,
        'unit_price' => 200.00,
    ]);

    return $order;
}

it('cancels pending orders older than 24 hours', function () {
    $customer = User::factory()->customer()->create();

    $staleOrder = Order::factory()->create([
        'customer_id' => $customer->id,
        'status' => 'pending',
        'created_at' => now()->subHours(25),
        'updated_at' => now()->subHours(25),
    ]);

    $freshOrder = Order::factory()->create([
        'customer_id' => $customer->id,
        'status' => 'pending',
        'created_at' => now()->subHours(4),
        'updated_at' => now()->subHours(4),
    ]);

    $completedOrder = Order::factory()->create([
        'customer_id' => $customer->id,
        'status' => 'completed',
        'created_at' => now()->subHours(30),
        'updated_at' => now()->subHours(30),
    ]);

    $exitCode = Artisan::call('order:cleanup-pending');

    expect($exitCode)->toBe(0)
        ->and($staleOrder->fresh()->status)->toBe('cancelled')
        ->and($freshOrder->fresh()->status)->toBe('pending')
        ->and($completedOrder->fresh()->status)->toBe('completed');

    $task = ScheduledTask::query()->where('task_key', 'order_cleanup_pending')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($task->status_payload['cancelled_orders'])->toBe(1);
});

it('deletes expired database sessions', function () {
    $expiredTimestamp = now()->subMinutes(config('session.lifetime', 120) + 10)->timestamp;
    $activeTimestamp = now()->subMinutes(10)->timestamp;

    DB::table('sessions')->insert([
        [
            'id' => 'expired-session',
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => 'payload',
            'last_activity' => $expiredTimestamp,
        ],
        [
            'id' => 'active-session',
            'user_id' => null,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest',
            'payload' => 'payload',
            'last_activity' => $activeTimestamp,
        ],
    ]);

    $exitCode = Artisan::call('session:cleanup');

    expect($exitCode)->toBe(0)
        ->and(DB::table('sessions')->where('id', 'expired-session')->exists())->toBeFalse()
        ->and(DB::table('sessions')->where('id', 'active-session')->exists())->toBeTrue();

    $task = ScheduledTask::query()->where('task_key', 'session_cleanup')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($task->status_payload['deleted_sessions'])->toBe(1);
});

it('prunes notifications older than 90 days', function () {
    $user = User::factory()->create();

    DB::table('notifications')->insert([
        [
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\\Notifications\\OldNotice',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['message' => 'old']),
            'read_at' => null,
            'created_at' => now()->subDays(100),
            'updated_at' => now()->subDays(100),
        ],
        [
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'type' => 'App\\Notifications\\RecentNotice',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['message' => 'recent']),
            'read_at' => null,
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ],
    ]);

    $exitCode = Artisan::call('notification:prune');

    expect($exitCode)->toBe(0)
        ->and(DB::table('notifications')->count())->toBe(1);

    $task = ScheduledTask::query()->where('task_key', 'notification_prune')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($task->status_payload['deleted_notifications'])->toBe(1);
});

it('archives old logs and keeps the newest log file', function () {
    Storage::fake('local');
    File::ensureDirectoryExists(storage_path('logs'));

    File::put(storage_path('logs/older.log'), 'older log');
    File::put(storage_path('logs/newer.log'), 'newer log');

    touch(storage_path('logs/older.log'), now()->subDays(7)->timestamp);
    touch(storage_path('logs/newer.log'), now()->timestamp);

    $exitCode = Artisan::call('log:rotate');

    expect($exitCode)->toBe(0)
        ->and(File::exists(storage_path('logs/newer.log')))->toBeTrue()
        ->and(File::exists(storage_path('logs/older.log')))->toBeFalse();

    $archives = collect(Storage::disk('local')->allFiles('maintenance/log-archives'));
    expect($archives->contains(fn (string $path) => str_contains($path, 'older.log')))->toBeTrue();

    $task = ScheduledTask::query()->where('task_key', 'log_rotate')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($task->status_payload['archived_files'])->toBe(1);
});

it('archives old audit rows before deleting them from the live table', function () {
    Storage::fake('local');

    $user = User::factory()->create();
    $order = makeCompletedOrder($user, now()->subDays(2)->toDateTimeString());

    DB::table(config('audit.drivers.database.table', 'audits'))->insert([
        'id' => (string) Str::uuid(),
        'user_type' => User::class,
        'user_id' => $user->id,
        'event' => 'updated',
        'auditable_type' => Order::class,
        'auditable_id' => $order->id,
        'old_values' => json_encode(['status' => 'pending']),
        'new_values' => json_encode(['status' => 'completed']),
        'url' => '/orders/'.$order->id,
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Pest',
        'tags' => 'maintenance-test',
        'created_at' => now()->subYear()->subDays(5),
        'updated_at' => now()->subYear()->subDays(5),
    ]);

    $oldAuditIds = Audit::query()
        ->where('created_at', '<', now()->subYear())
        ->pluck('id');

    $exitCode = Artisan::call('audit:archive');

    expect($exitCode)->toBe(0)
        ->and(Audit::query()->whereIn('id', $oldAuditIds)->exists())->toBeFalse();

    $archives = Storage::disk('local')->allFiles('maintenance/audit-archives');
    expect($archives)->toHaveCount(2)
        ->and(collect($archives)->contains(fn (string $path) => str_contains($path, '.manifest.json')))->toBeTrue();

    $task = ScheduledTask::query()->where('task_key', 'audit_archive')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($task->status_payload['archived_rows'])->toBeGreaterThan(0)
        ->and($task->status_payload['deleted_rows'])->toBeGreaterThan(0);
});
