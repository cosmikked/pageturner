<?php

use App\Enums\OperationalLogStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('filename');
            $table->string('storage_disk', 50)->default('local');
            $table->string('file_path');
            $table->string('file_format', 20);
            $table->string('duplicate_strategy', 50)->nullable();
            $table->string('status', 20)->default(OperationalLogStatus::Pending->value);
            $table->unsignedBigInteger('total_rows')->default(0);
            $table->unsignedBigInteger('processed_rows')->default(0);
            $table->unsignedBigInteger('success_count')->default(0);
            $table->unsignedBigInteger('failure_count')->default(0);
            $table->string('failure_report_path')->nullable();
            $table->json('failure_details')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('export_type', 100);
            $table->string('file_format', 20);
            $table->json('filters')->nullable();
            $table->json('selected_columns')->nullable();
            $table->string('status', 20)->default(OperationalLogStatus::Pending->value);
            $table->unsignedBigInteger('record_count')->default(0);
            $table->string('storage_disk', 50)->default('local');
            $table->string('output_path')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('downloaded_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['user_id', 'status']);
            $table->index(['export_type', 'file_format']);
        });

        Schema::create('scheduled_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('task_key', 100);
            $table->string('command_name', 150);
            $table->string('status', 20)->default(OperationalLogStatus::Pending->value);
            $table->smallInteger('exit_code')->nullable();
            $table->unsignedBigInteger('duration_ms')->nullable();
            $table->text('message')->nullable();
            $table->text('error_summary')->nullable();
            $table->json('run_context')->nullable();
            $table->json('status_payload')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['command_name', 'status']);
            $table->index(['task_key', 'created_at']);
            $table->index(['initiated_by', 'status']);
        });

        Schema::create('backup_monitoring', function (Blueprint $table) {
            $table->id();
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('backup_type', 50);
            $table->string('storage_disk', 50)->default('local');
            $table->string('archive_path')->nullable();
            $table->unsignedBigInteger('archive_size_bytes')->nullable();
            $table->string('status', 20)->default(OperationalLogStatus::Pending->value);
            $table->string('verification_status', 30)->default(OperationalLogStatus::Pending->value);
            $table->string('health_status', 30)->default(OperationalLogStatus::Pending->value);
            $table->text('failure_message')->nullable();
            $table->json('status_payload')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['verification_status', 'health_status']);
            $table->index(['initiated_by', 'status']);
        });

        Schema::create('api_rate_limits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('limiter_key', 150);
            $table->string('scope', 50);
            $table->string('endpoint')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->unsignedBigInteger('hit_count')->default(1);
            $table->timestamp('last_hit_at');
            $table->boolean('throttled')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['limiter_key', 'last_hit_at']);
            $table->index(['scope', 'last_hit_at']);
            $table->index(['user_id', 'last_hit_at']);
            $table->index(['ip_address', 'last_hit_at']);
            $table->index(['throttled', 'last_hit_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_rate_limits');
        Schema::dropIfExists('backup_monitoring');
        Schema::dropIfExists('scheduled_tasks');
        Schema::dropIfExists('export_logs');
        Schema::dropIfExists('import_logs');
    }
};
