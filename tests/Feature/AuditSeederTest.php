<?php

use App\Models\Audit;
use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\AuditSeeder;

it('seeds representative audit logs across auth, data, security, and system categories', function () {
    $admin = User::factory()->admin()->create();
    $customerOne = User::factory()->customer()->create();
    $customerTwo = User::factory()->customer()->create();
    $customerThree = User::factory()->customer()->create();
    $category = Category::factory()->create();
    $book = Book::factory()->create(['category_id' => $category->id]);
    $order = Order::factory()->create(['customer_id' => $customerOne->id]);
    Review::factory()->create([
        'customer_id' => $customerOne->id,
        'book_id' => $book->id,
    ]);

    $this->seed(AuditSeeder::class);

    expect(Audit::query()->count())->toBeGreaterThan(25)
        ->and(Audit::query()->where('event', 'login')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'logout')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'login_failed')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'password_changed')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'email_verified')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'order_status_updated')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'review_moderated')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'role_changed')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'admin_backup_run')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'audit_trail_exported')->exists())->toBeTrue();
});

it('marks seeded audit rows with metadata, checksums, and critical tags while skipping unsupported 2fa events', function () {
    User::factory()->admin()->create();
    $customer = User::factory()->customer()->create();
    $category = Category::factory()->create();
    $book = Book::factory()->create(['category_id' => $category->id]);
    Order::factory()->create(['customer_id' => $customer->id]);
    Review::factory()->create([
        'customer_id' => $customer->id,
        'book_id' => $book->id,
    ]);

    $this->seed(AuditSeeder::class);

    $seededAudit = Audit::query()
        ->where('tags', 'like', '%seeded%')
        ->latest('created_at')
        ->first();

    expect($seededAudit)->not->toBeNull()
        ->and($seededAudit->checksum)->not->toBeNull()
        ->and($seededAudit->metadata)->toBeArray()
        ->and($seededAudit->metadata['seeded_by'] ?? null)->toBe('database_seeder')
        ->and(Audit::query()->where('event', 'role_changed')->where('tags', 'like', '%critical%')->exists())->toBeTrue()
        ->and(Audit::query()->where('event', 'audit_trail_exported')->where('tags', 'like', '%critical%')->exists())->toBeFalse()
        ->and(Audit::query()->whereIn('event', ['two_factor_enabled', 'two_factor_disabled'])->exists())->toBeFalse();
});
