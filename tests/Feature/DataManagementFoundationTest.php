<?php

use App\Enums\OperationalLogStatus;
use App\Models\ApiRateLimit;
use App\Models\Audit;
use App\Models\Book;
use App\Models\Category;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('creates the foundation tables with the expected columns', function () {
    expect(Schema::hasTable('import_logs'))->toBeTrue()
        ->and(Schema::hasTable('export_logs'))->toBeTrue()
        ->and(Schema::hasTable('scheduled_tasks'))->toBeTrue()
        ->and(Schema::hasTable('backup_monitoring'))->toBeTrue()
        ->and(Schema::hasTable('api_rate_limits'))->toBeTrue()
        ->and(Schema::hasTable('audits'))->toBeTrue();

    expect(Schema::hasColumns('import_logs', [
        'user_id',
        'filename',
        'file_path',
        'status',
        'failure_details',
        'metadata',
        'started_at',
        'finished_at',
    ]))->toBeTrue();

    expect(Schema::hasColumns('export_logs', [
        'export_type',
        'filters',
        'selected_columns',
        'record_count',
        'downloaded_at',
    ]))->toBeTrue();

    expect(Schema::hasColumns('scheduled_tasks', [
        'initiated_by',
        'task_key',
        'command_name',
        'run_context',
        'status_payload',
    ]))->toBeTrue();

    expect(Schema::hasColumns('backup_monitoring', [
        'backup_type',
        'archive_path',
        'status',
        'verification_status',
        'health_status',
    ]))->toBeTrue();

    expect(Schema::hasColumns('api_rate_limits', [
        'limiter_key',
        'scope',
        'ip_address',
        'hit_count',
        'throttled',
    ]))->toBeTrue();
});

it('casts operational log JSON fields and statuses correctly', function () {
    $user = User::factory()->create();

    $importLog = ImportLog::create([
        'user_id' => $user->id,
        'filename' => 'books.xlsx',
        'storage_disk' => 'local',
        'file_path' => 'imports/books.xlsx',
        'file_format' => 'xlsx',
        'duplicate_strategy' => 'skip',
        'status' => OperationalLogStatus::Processing,
        'total_rows' => 10,
        'processed_rows' => 5,
        'success_count' => 4,
        'failure_count' => 1,
        'failure_details' => [['row' => 3, 'message' => 'Invalid ISBN']],
        'metadata' => ['trigger' => 'manual'],
        'started_at' => now(),
    ]);

    $exportLog = ExportLog::create([
        'user_id' => $user->id,
        'export_type' => 'books',
        'file_format' => 'csv',
        'filters' => ['category' => [1, 2]],
        'selected_columns' => ['title', 'isbn'],
        'status' => OperationalLogStatus::Pending,
        'record_count' => 25,
    ]);

    $rateLimit = ApiRateLimit::create([
        'user_id' => $user->id,
        'limiter_key' => 'user:'.$user->id,
        'scope' => 'standard',
        'endpoint' => '/api/books',
        'ip_address' => '127.0.0.1',
        'hit_count' => 2,
        'last_hit_at' => now(),
        'throttled' => true,
        'metadata' => ['remaining' => 0],
    ]);

    expect($importLog->fresh()->status)->toBe(OperationalLogStatus::Processing)
        ->and($importLog->fresh()->failure_details)->toBeArray()
        ->and($importLog->fresh()->metadata['trigger'])->toBe('manual')
        ->and($exportLog->fresh()->selected_columns)->toBe(['title', 'isbn'])
        ->and($rateLimit->fresh()->throttled)->toBeTrue()
        ->and($rateLimit->fresh()->metadata['remaining'])->toBe(0);
});

it('creates audits for audited models and excludes sensitive attributes', function () {
    $user = User::factory()->create([
        'password' => 'initial-password',
    ]);

    $user->update([
        'password' => 'updated-password',
        'name' => 'Updated Name',
    ]);

    $audit = Audit::query()
        ->where('auditable_type', User::class)
        ->where('auditable_id', $user->id)
        ->latest('created_at')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->id)->toBeString()
        ->and($audit->new_values)->toBeArray()
        ->and($audit->new_values)->not->toHaveKey('password')
        ->and($audit->old_values)->not->toHaveKey('password');
});

it('does not create audit entries for unaudited foundation log models', function () {
    $user = User::factory()->create();

    ImportLog::create([
        'user_id' => $user->id,
        'filename' => 'catalog.csv',
        'storage_disk' => 'local',
        'file_path' => 'imports/catalog.csv',
        'file_format' => 'csv',
        'status' => OperationalLogStatus::Pending,
    ]);

    expect(Audit::query()->where('auditable_type', ImportLog::class)->exists())->toBeFalse();
});

it('supports audited CRUD on core catalog models after the new foundation migrations', function () {
    $category = Category::factory()->create();

    $book = Book::factory()->create([
        'category_id' => $category->id,
    ]);

    $book->update([
        'price' => 99.99,
    ]);

    expect(DB::table('audits')->where('auditable_type', Book::class)->count())->toBeGreaterThanOrEqual(2);
});
