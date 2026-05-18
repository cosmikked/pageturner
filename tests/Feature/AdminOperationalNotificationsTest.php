<?php

use App\Enums\OperationalLogStatus;
use App\Mail\DailySalesReportMail;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\BackupCommandRunner;
use App\Services\UserImportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

function makeNotificationCsvUpload(string $name, string $contents): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $contents);
}

function createCompletedSalesOrderForNotification(User $user, string $createdAt): Order
{
    $order = Order::factory()->create([
        'customer_id' => $user->id,
        'status' => 'completed',
        'created_at' => $createdAt,
        'updated_at' => $createdAt,
        'item_count' => 1,
        'total_amount' => 350.00,
        'reference_number' => 'ORD-'.strtoupper(fake()->bothify('??##??##')),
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

it('creates import notifications for admins and exposes them in the bell feed', function () {
    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.import.store'), [
        'import_file' => makeNotificationCsvUpload('users.csv', implode("\n", [
            'name,email',
            'Alice Smith,alice@example.com',
        ])),
        'duplicate_strategy' => 'skip',
        'role' => 'customer',
        'default_password' => 'Welcome123!',
    ])->assertRedirect(route('admin.users.index'));

    $adminNotifications = $admin->fresh()->notifications()->latest()->get();
    $otherAdminNotifications = $otherAdmin->fresh()->notifications()->latest()->get();

    expect($adminNotifications)->toHaveCount(2)
        ->and($otherAdminNotifications)->toHaveCount(2)
        ->and($adminNotifications->pluck('data.event')->all())->toContain('queued', 'completed')
        ->and($adminNotifications->pluck('data.task_category')->unique()->all())->toBe(['import']);

    $this->actingAs($admin)
        ->get(route('admin.notifications.index'))
        ->assertOk()
        ->assertJsonPath('unread_count', 2)
        ->assertJsonPath('notifications.0.task_category', 'import');

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('adminNotifications(', false);
});

it('creates queued and completed notifications for large admin exports', function () {
    Storage::fake('local');

    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();

    User::factory()->count(1001)->customer()->create();

    $this->actingAs($admin)->post(route('admin.users.export.store'), [
        'format' => 'csv',
        'redaction_mode' => 'none',
        'columns' => ['name', 'email', 'role'],
    ])->assertRedirect(route('admin.users.index'));

    $events = $admin->fresh()->notifications()
        ->get()
        ->map(fn ($notification) => data_get($notification->data, 'event'))
        ->all();

    expect($events)->toContain('queued', 'completed')
        ->and($otherAdmin->fresh()->notifications()->count())->toBe(2);

    $completedNotification = $admin->fresh()->notifications()
        ->get()
        ->first(fn ($notification) => data_get($notification->data, 'event') === 'completed');

    expect(data_get($completedNotification?->data, 'download_url'))->not->toBeNull();
});

it('creates backup notifications and lets admins mark them as read', function () {
    $runner = Mockery::mock(BackupCommandRunner::class);
    $runner->shouldReceive('runBackup')->once()->with(true)->andReturn([
        'exit_code' => 0,
        'output' => 'Backup completed.',
    ]);
    $runner->shouldReceive('findLatestBackupArtifact')->once()->andReturn([
        'storage_disk' => 'local',
        'archive_path' => 'Laravel/manual-backup.zip',
        'archive_size_bytes' => 2048,
    ]);

    $this->app->instance(BackupCommandRunner::class, $runner);

    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.backups.run'))
        ->assertRedirect(route('admin.data-management.index'));

    expect($admin->fresh()->notifications)->toHaveCount(2)
        ->and($otherAdmin->fresh()->notifications)->toHaveCount(2);

    $notification = $admin->fresh()->unreadNotifications()->latest()->first();

    $this->actingAs($admin)
        ->post(route('admin.notifications.read', $notification->id))
        ->assertOk();

    expect($admin->fresh()->unreadNotifications()->count())->toBe(1);

    $this->actingAs($admin)
        ->post(route('admin.notifications.read-all'))
        ->assertOk();

    expect($admin->fresh()->unreadNotifications()->count())->toBe(0);
});

it('creates scheduled report notifications for admins', function () {
    Storage::fake('local');
    Mail::fake();

    $admin = User::factory()->admin()->create();
    $otherAdmin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();

    createCompletedSalesOrderForNotification($customer, now()->subDay()->setTime(9, 0)->toDateTimeString());

    Artisan::call('reports:send-daily-sales');

    Mail::assertSent(DailySalesReportMail::class, fn (DailySalesReportMail $mail) => $mail->hasTo($admin->email));

    $notifications = $admin->fresh()->notifications()->latest()->get();

    expect($notifications)->toHaveCount(2)
        ->and($otherAdmin->fresh()->notifications()->count())->toBe(2)
        ->and($notifications->pluck('data.event')->all())->toContain('queued', 'completed')
        ->and($notifications->pluck('data.task_category')->unique()->all())->toBe(['report']);
});

it('creates failed import notifications and blocks non-admin access to notification endpoints', function () {
    $admin = User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();

    $importLog = ImportLog::create([
        'user_id' => $admin->id,
        'filename' => 'broken-users.csv',
        'storage_disk' => 'public',
        'file_path' => 'imports/users/broken-users.csv',
        'file_format' => 'csv',
        'duplicate_strategy' => 'skip',
        'status' => OperationalLogStatus::Processing,
    ]);

    app(UserImportService::class)->markAsFailed($importLog, 'The import file could not be processed.');

    $failedNotification = $admin->fresh()->notifications()->latest()->first();

    expect(data_get($failedNotification?->data, 'event'))->toBe('failed')
        ->and(data_get($failedNotification?->data, 'task_category'))->toBe('import');

    $this->actingAs($customer)
        ->get(route('admin.notifications.index'))
        ->assertNotFound();
});
