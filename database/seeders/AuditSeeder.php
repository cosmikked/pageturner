<?php

namespace Database\Seeders;

use App\Enums\OperationalLogStatus;
use App\Models\Audit;
use App\Models\BackupMonitoring;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\AuditTrailService;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class AuditSeeder extends Seeder
{
    protected Carbon $cursor;

    public function run(): void
    {
        $this->cursor = now()->subDays(18)->startOfDay();

        $this->command?->info('Seeding audit logs...');

        $alertsEnabled = config('audit.alerts.enabled', true);
        Config::set('audit.alerts.enabled', false);

        $guard = Auth::guard(config('audit.user.guards.0', 'web'));
        $previousUser = $guard->user();

        try {
            $context = $this->bootstrapContext();

            $this->seedAuthenticationEvents($context);
            $this->seedPackageCrudAudits($context);
            $this->seedBusinessDataEvents($context);
            $this->seedSecurityEvents($context);
            $this->seedSystemEvents($context);
        } finally {
            $this->restoreGuardUser($guard, $previousUser);
            Carbon::setTestNow();
            Config::set('audit.alerts.enabled', $alertsEnabled);
        }
    }

    protected function bootstrapContext(): array
    {
        $admin = User::query()->where('role', 'admin')->first() ?? User::factory()->admin()->create();

        $customers = User::query()->where('role', 'customer')->limit(3)->get();

        while ($customers->count() < 3) {
            $customers->push(User::factory()->customer()->create());
        }

        $category = Category::query()->first() ?? Category::factory()->create();
        $book = Book::query()->first() ?? Book::factory()->create(['category_id' => $category->id]);
        $order = Order::query()->first() ?? Order::factory()->create([
            'customer_id' => $customers->first()->id,
            'status' => 'pending',
        ]);
        $review = Review::query()->first() ?? Review::factory()->create([
            'customer_id' => $customers->first()->id,
            'book_id' => $book->id,
        ]);

        return [
            'admin' => $admin,
            'customers' => $customers->values(),
            'category' => $category,
            'book' => $book,
            'order' => $order,
            'review' => $review,
            'audit_service' => app(AuditTrailService::class),
        ];
    }

    protected function seedAuthenticationEvents(array $context): void
    {
        $service = $context['audit_service'];
        $customer = $context['customers'][0];

        $this->atNextTimestamp(fn () => $service->record('login', $customer, [], [
            'authenticated' => true,
        ], $this->seededMetadata(['guard' => 'web']), ['seeded', 'auth'], $customer));

        $this->atNextTimestamp(fn () => $service->record('logout', $customer, [
            'authenticated' => true,
        ], [
            'authenticated' => false,
        ], $this->seededMetadata(['guard' => 'web']), ['seeded', 'auth'], $customer));

        $this->atNextTimestamp(fn () => $service->record('login_failed', $customer, [], [
            'email' => $customer->email,
        ], $this->seededMetadata(['reason' => 'invalid_credentials']), ['seeded', 'auth', 'critical'], null));

        $this->atNextTimestamp(fn () => $service->record('login_lockout', $customer, [], [
            'email' => $customer->email,
        ], $this->seededMetadata(['seconds' => 300]), ['seeded', 'auth', 'critical'], null));

        $this->atNextTimestamp(fn () => $service->record('password_changed', $customer, [
            'must_change_password' => true,
        ], [
            'must_change_password' => false,
        ], $this->seededMetadata(), ['seeded', 'auth'], $customer));

        $this->atNextTimestamp(fn () => $service->record('email_verified', $customer, [
            'email_verified_at' => null,
        ], [
            'email_verified_at' => $this->timestampString(),
        ], $this->seededMetadata(), ['seeded', 'security', 'critical'], $customer));

        $this->atNextTimestamp(fn () => $service->record('email_verification_reset', $customer, [
            'email' => $customer->email,
            'email_verified_at' => $this->timestampString(),
        ], [
            'email' => 'seeded-'.$customer->email,
            'email_verified_at' => null,
        ], $this->seededMetadata(), ['seeded', 'security', 'critical'], $customer));
    }

    protected function seedPackageCrudAudits(array $context): void
    {
        $admin = $context['admin'];
        $bookCategory = $context['category'];
        $customer = $context['customers'][1];
        $service = $context['audit_service'];

        $sourceBook = $context['book'];
        $sourceReview = $context['review'];

        $this->actingAs($admin, function () use ($admin, $bookCategory, $customer, $service, $sourceBook, $sourceReview): void {
            $category = $this->atNextTimestamp(fn () => Category::create([
                'name' => 'Seeded Audit Category',
                'description' => 'Category used to seed audit CRUD trails.',
            ]));
            $this->atNextTimestamp(fn () => $category->update(['description' => 'Updated seeded category description.']));
            $this->atNextTimestamp(fn () => $category->delete());
            $this->annotateLatestAudits(Category::class, $category->id, 3, ['seeded', 'catalog']);

            $book = $this->atNextTimestamp(fn () => Book::create([
                'category_id' => $bookCategory->id,
                'title' => 'Seeded Audit Book',
                'isbn' => fake()->unique()->isbn13(),
                'price' => 49.99,
                'stock_quantity' => 12,
                'description' => 'Book used to seed audit CRUD trails.',
                'cover_image_url' => 'https://example.com/seeded-book.jpg',
                'author' => 'Seeder Bot',
                'publication_year' => 2024,
            ]));
            $this->atNextTimestamp(fn () => $book->update([
                'price' => 59.99,
                'stock_quantity' => 8,
            ]));
            $this->atNextTimestamp(fn () => $book->delete());
            $this->annotateLatestAudits(Book::class, $book->id, 3, ['seeded', 'catalog']);

            $order = $this->atNextTimestamp(fn () => Order::create([
                'customer_id' => $customer->id,
                'total_amount' => 299.99,
                'status' => 'pending',
                'street' => '123 Seeded Street',
                'baranggay' => 'Audit',
                'city' => 'Manila',
                'province' => 'Metro Manila',
                'postal_code' => '1000',
                'reference_number' => strtoupper(fake()->bothify('SEED######')),
                'item_count' => 1,
            ]));
            $this->atNextTimestamp(fn () => $order->update(['status' => 'processing']));
            $this->atNextTimestamp(fn () => $order->delete());
            $this->annotateLatestAudits(Order::class, $order->id, 3, ['seeded', 'orders']);

            $review = $this->atNextTimestamp(fn () => Review::create([
                'customer_id' => $customer->id,
                'book_id' => $sourceBook->id,
                'rating' => 4,
                'comment' => 'Seeded review created for audit CRUD coverage.',
            ]));
            $this->atNextTimestamp(fn () => $review->update([
                'rating' => 5,
                'comment' => 'Updated seeded review for audit coverage.',
            ]));
            $this->atNextTimestamp(fn () => $review->delete());
            $this->annotateLatestAudits(Review::class, $review->id, 3, ['seeded', 'reviews']);

            $this->atNextTimestamp(fn () => $service->record('review_moderated', $sourceReview, [
                'rating' => $sourceReview->rating,
                'comment' => $sourceReview->comment,
            ], [], $this->seededMetadata(['action' => 'deleted']), ['seeded', 'reviews'], $admin));

            $this->atNextTimestamp(fn () => $service->record('admin_resource_deleted', $sourceBook, [
                'title' => $sourceBook->title,
                'isbn' => $sourceBook->isbn,
            ], [], $this->seededMetadata(['resource' => 'book']), ['seeded', 'critical', 'catalog'], $admin));
        });
    }

    protected function seedBusinessDataEvents(array $context): void
    {
        $service = $context['audit_service'];
        $admin = $context['admin'];
        $order = $context['order'];

        $this->atNextTimestamp(fn () => $service->record('order_status_updated', $order, [
            'status' => 'pending',
        ], [
            'status' => 'processing',
        ], $this->seededMetadata(['reference_number' => $order->reference_number]), ['seeded', 'orders'], $admin));
    }

    protected function seedSecurityEvents(array $context): void
    {
        $service = $context['audit_service'];
        $admin = $context['admin'];
        $customer = $context['customers'][2];

        $this->atNextTimestamp(function () use ($service, $admin, $customer): void {
            $oldRole = $customer->role;
            $customer->update(['role' => 'admin']);

            $service->record('role_changed', $customer, [
                'role' => $oldRole,
            ], [
                'role' => $customer->role,
            ], $this->seededMetadata(), ['seeded', 'security', 'critical'], $admin);
        });
    }

    protected function seedSystemEvents(array $context): void
    {
        $service = $context['audit_service'];
        $admin = $context['admin'];

        $backupRun = BackupMonitoring::create([
            'initiated_by' => $admin->id,
            'backup_type' => 'manual',
            'storage_disk' => 'local',
            'archive_path' => 'backups/manual-seeded.zip',
            'archive_size_bytes' => 1024,
            'status' => OperationalLogStatus::Completed,
            'verification_status' => 'verified',
            'health_status' => 'healthy',
            'metadata' => ['seeded_by' => 'database_seeder'],
            'started_at' => now()->subDays(5),
            'finished_at' => now()->subDays(5)->addMinutes(3),
        ]);

        $backupFailed = BackupMonitoring::create([
            'initiated_by' => null,
            'backup_type' => 'scheduled_daily',
            'storage_disk' => 'local',
            'archive_path' => null,
            'archive_size_bytes' => null,
            'status' => OperationalLogStatus::Failed,
            'verification_status' => 'failed',
            'health_status' => 'failed',
            'failure_message' => 'Seeded backup verification failure.',
            'metadata' => ['seeded_by' => 'database_seeder'],
            'started_at' => now()->subDays(4),
            'finished_at' => now()->subDays(4)->addMinutes(2),
        ]);

        $bookImportQueued = ImportLog::create([
            'user_id' => $admin->id,
            'filename' => 'seeded-books.csv',
            'storage_disk' => 'local',
            'file_path' => 'imports/books/seeded-books.csv',
            'file_format' => 'csv',
            'duplicate_strategy' => 'skip',
            'status' => OperationalLogStatus::Pending,
            'metadata' => ['seeded_by' => 'database_seeder'],
        ]);

        $bookImportCompleted = ImportLog::create([
            'user_id' => $admin->id,
            'filename' => 'seeded-books-complete.csv',
            'storage_disk' => 'local',
            'file_path' => 'imports/books/seeded-books-complete.csv',
            'file_format' => 'csv',
            'duplicate_strategy' => 'update',
            'status' => OperationalLogStatus::Completed,
            'total_rows' => 25,
            'processed_rows' => 25,
            'success_count' => 24,
            'failure_count' => 1,
            'metadata' => ['seeded_by' => 'database_seeder'],
            'started_at' => now()->subDays(7),
            'finished_at' => now()->subDays(7)->addMinutes(4),
        ]);

        $userImportFailed = ImportLog::create([
            'user_id' => $admin->id,
            'filename' => 'seeded-users-failed.xlsx',
            'storage_disk' => 'local',
            'file_path' => 'imports/users/seeded-users-failed.xlsx',
            'file_format' => 'xlsx',
            'duplicate_strategy' => 'skip',
            'status' => OperationalLogStatus::Failed,
            'failure_count' => 3,
            'metadata' => ['seeded_by' => 'database_seeder', 'import_type' => 'users'],
            'started_at' => now()->subDays(6),
            'finished_at' => now()->subDays(6)->addMinutes(6),
        ]);

        $bookExportQueued = ExportLog::create([
            'user_id' => $admin->id,
            'export_type' => 'books',
            'file_format' => 'csv',
            'filters' => ['category' => 'technology'],
            'selected_columns' => ['title', 'isbn', 'price'],
            'status' => OperationalLogStatus::Pending,
            'record_count' => 150,
            'storage_disk' => 'local',
            'metadata' => ['seeded_by' => 'database_seeder'],
            'queued_at' => now()->subDays(5),
        ]);

        $bookExportCompleted = ExportLog::create([
            'user_id' => $admin->id,
            'export_type' => 'books',
            'file_format' => 'pdf',
            'filters' => ['stock_status' => 'low_stock'],
            'selected_columns' => ['title', 'stock_quantity'],
            'status' => OperationalLogStatus::Completed,
            'record_count' => 40,
            'storage_disk' => 'local',
            'output_path' => 'exports/books/seeded-books.pdf',
            'metadata' => ['seeded_by' => 'database_seeder'],
            'queued_at' => now()->subDays(5),
            'started_at' => now()->subDays(5)->addMinute(),
            'finished_at' => now()->subDays(5)->addMinutes(3),
        ]);

        $userExportFailed = ExportLog::create([
            'user_id' => $admin->id,
            'export_type' => 'users',
            'file_format' => 'xlsx',
            'filters' => ['role' => 'customer'],
            'selected_columns' => ['name', 'email', 'role'],
            'status' => OperationalLogStatus::Failed,
            'record_count' => 80,
            'storage_disk' => 'local',
            'metadata' => ['seeded_by' => 'database_seeder', 'redaction_mode' => 'none'],
            'queued_at' => now()->subDays(4),
            'started_at' => now()->subDays(4)->addMinute(),
            'finished_at' => now()->subDays(4)->addMinutes(2),
        ]);

        $orderExportCompleted = ExportLog::create([
            'user_id' => $admin->id,
            'export_type' => 'admin_order_export',
            'file_format' => 'csv',
            'filters' => ['status' => 'completed'],
            'selected_columns' => ['reference_number', 'status', 'total_amount'],
            'status' => OperationalLogStatus::Completed,
            'record_count' => 60,
            'storage_disk' => 'local',
            'output_path' => 'exports/orders/seeded-orders.csv',
            'metadata' => ['seeded_by' => 'database_seeder'],
            'queued_at' => now()->subDays(3),
            'started_at' => now()->subDays(3)->addMinute(),
            'finished_at' => now()->subDays(3)->addMinutes(2),
        ]);

        $orderExportFailed = ExportLog::create([
            'user_id' => $admin->id,
            'export_type' => 'financial_revenue_summary',
            'file_format' => 'pdf',
            'filters' => ['date_from' => now()->subMonth()->toDateString()],
            'selected_columns' => ['order_date', 'gross_revenue'],
            'status' => OperationalLogStatus::Failed,
            'record_count' => 12,
            'storage_disk' => 'local',
            'metadata' => ['seeded_by' => 'database_seeder'],
            'queued_at' => now()->subDays(2),
            'started_at' => now()->subDays(2)->addMinute(),
            'finished_at' => now()->subDays(2)->addMinutes(2),
        ]);

        $invoiceExport = ExportLog::create([
            'user_id' => $context['customers'][0]->id,
            'export_type' => 'customer_order_invoice',
            'file_format' => 'pdf',
            'filters' => ['order_id' => $context['order']->id],
            'selected_columns' => [],
            'status' => OperationalLogStatus::Completed,
            'record_count' => 1,
            'storage_disk' => 'local',
            'output_path' => 'exports/orders/seeded-invoice.pdf',
            'metadata' => ['seeded_by' => 'database_seeder'],
            'queued_at' => now()->subDay(),
            'started_at' => now()->subDay()->addMinute(),
            'finished_at' => now()->subDay()->addMinutes(2),
        ]);

        $events = [
            ['admin_backup_run', $backupRun, ['backup_type' => 'manual', 'status' => 'queued'], ['seeded', 'system', 'critical'], $admin],
            ['backup_completed', $backupRun, ['backup_type' => 'manual', 'archive_path' => $backupRun->archive_path], ['seeded', 'system'], $admin],
            ['backup_failed', $backupFailed, ['backup_type' => 'scheduled_daily', 'error' => $backupFailed->failure_message], ['seeded', 'system'], null],
            ['book_import_queued', $bookImportQueued, ['filename' => $bookImportQueued->filename, 'status' => 'pending'], ['seeded', 'system', 'imports'], $admin],
            ['book_import_completed', $bookImportCompleted, ['filename' => $bookImportCompleted->filename, 'success_count' => 24, 'failure_count' => 1], ['seeded', 'system', 'imports'], $admin],
            ['user_import_failed', $userImportFailed, ['filename' => $userImportFailed->filename, 'error' => 'Validation errors found.'], ['seeded', 'system', 'imports'], $admin],
            ['book_export_queued', $bookExportQueued, ['record_count' => $bookExportQueued->record_count, 'format' => 'csv'], ['seeded', 'system', 'exports'], $admin],
            ['book_export_completed', $bookExportCompleted, ['record_count' => $bookExportCompleted->record_count, 'format' => 'pdf'], ['seeded', 'system', 'exports'], $admin],
            ['user_export_failed', $userExportFailed, ['record_count' => $userExportFailed->record_count, 'error' => 'Seeded export failure.'], ['seeded', 'system', 'exports'], $admin],
            ['order_export_completed', $orderExportCompleted, ['export_type' => $orderExportCompleted->export_type, 'record_count' => $orderExportCompleted->record_count], ['seeded', 'system', 'exports'], $admin],
            ['order_export_failed', $orderExportFailed, ['export_type' => $orderExportFailed->export_type, 'record_count' => $orderExportFailed->record_count, 'error' => 'Seeded report timeout.'], ['seeded', 'system', 'exports'], $admin],
            ['invoice_export_completed', $invoiceExport, ['order_id' => $context['order']->id, 'reference_number' => $context['order']->reference_number], ['seeded', 'system', 'exports'], $context['customers'][0]],
        ];

        foreach ($events as [$event, $target, $metadata, $tags, $actor]) {
            $this->atNextTimestamp(fn () => $service->record(
                $event,
                $target,
                [],
                [],
                $this->seededMetadata($metadata),
                $tags,
                $actor,
                $target->id,
            ));
        }

        $this->atNextTimestamp(fn () => $service->record(
            'audit_trail_exported',
            Audit::class,
            [],
            ['format' => 'csv', 'row_count' => 32],
            $this->seededMetadata(['filters' => ['critical_only' => true]]),
            ['seeded', 'security'],
            $admin,
            0
        ));

        $this->atNextTimestamp(fn () => $service->recordSettingsChange(
            ['backup_window' => '02:00', 'alerts_enabled' => false],
            ['backup_window' => '03:00', 'alerts_enabled' => true],
            $this->seededMetadata()
        ));

        $latestSettingsAudit = Audit::query()
            ->where('event', 'settings_changed')
            ->latest('created_at')
            ->first();

        if ($latestSettingsAudit) {
            $this->annotateAudits(collect([$latestSettingsAudit]), ['seeded', 'system']);
        }
    }

    protected function actingAs(User $user, callable $callback): mixed
    {
        $guard = Auth::guard(config('audit.user.guards.0', 'web'));
        $previousUser = $guard->user();
        $guard->setUser($user);

        try {
            return $callback();
        } finally {
            $this->restoreGuardUser($guard, $previousUser);
        }
    }

    protected function restoreGuardUser(mixed $guard, ?Authenticatable $user): void
    {
        if ($user) {
            $guard->setUser($user);

            return;
        }

        $guard->logout();
    }

    protected function atNextTimestamp(callable $callback): mixed
    {
        $timestamp = $this->cursor->copy();
        Carbon::setTestNow($timestamp);
        $result = $callback();
        Carbon::setTestNow();
        $this->cursor->addHours(6);

        return $result;
    }

    protected function annotateLatestAudits(string $auditableType, mixed $auditableId, int $count, array $tags): void
    {
        $audits = Audit::query()
            ->where('auditable_type', $auditableType)
            ->where('auditable_id', $auditableId)
            ->latest('created_at')
            ->limit($count)
            ->get();

        $this->annotateAudits($audits, $tags);
    }

    protected function annotateAudits(Collection $audits, array $tags): void
    {
        $service = app(AuditTrailService::class);
        $existingMetadata = [];

        foreach ($audits as $audit) {
            $existingMetadata = is_array($audit->metadata) ? $audit->metadata : [];
            $updatedMetadata = array_merge($existingMetadata, $this->seededMetadata());
            $updatedTags = $this->mergeTags((string) $audit->tags, $tags);

            DB::table(config('audit.drivers.database.table', 'audits'))
                ->where('id', $audit->id)
                ->update([
                    'metadata' => json_encode($updatedMetadata, JSON_UNESCAPED_SLASHES),
                    'tags' => $updatedTags,
                    'checksum' => $service->generateChecksum([
                        'id' => $audit->id,
                        'user_type' => $audit->user_type,
                        'user_id' => $audit->user_id,
                        'event' => $audit->event,
                        'auditable_type' => $audit->auditable_type,
                        'auditable_id' => $audit->auditable_id,
                        'old_values' => $audit->old_values,
                        'new_values' => $audit->new_values,
                        'url' => $audit->url,
                        'ip_address' => $audit->ip_address,
                        'user_agent' => $audit->user_agent,
                        'tags' => $updatedTags,
                        'metadata' => $updatedMetadata,
                    ]),
                ]);
        }
    }

    protected function seededMetadata(array $metadata = []): array
    {
        return array_merge([
            'seeded_by' => 'database_seeder',
            'seeded_at' => $this->timestampString(),
        ], $metadata);
    }

    protected function mergeTags(string $existingTags, array $newTags): string
    {
        $tags = array_filter(array_map('trim', explode(',', $existingTags)));
        $tags = array_merge($tags, $newTags);

        return implode(',', array_values(array_unique(array_filter($tags))));
    }

    protected function timestampString(): string
    {
        return $this->cursor->copy()->toDateTimeString();
    }
}
