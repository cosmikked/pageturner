<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $connection = config('audit.drivers.database.connection', config('database.default'));
        $tableName = config('audit.drivers.database.table', 'audits');
        $morphPrefix = config('audit.user.morph_prefix', 'user');

        Schema::connection($connection)->table($tableName, function (Blueprint $table) use ($connection, $morphPrefix, $tableName): void {
            if (! Schema::connection($connection)->hasColumn($tableName, 'metadata')) {
                $table->json('metadata')->nullable()->after('tags');
            }

            if (! Schema::connection($connection)->hasColumn($tableName, 'checksum')) {
                $table->string('checksum', 64)->nullable()->after('metadata');
            }

            $table->index([$morphPrefix . '_id', 'event', 'created_at'], 'audits_user_event_created_idx');
            $table->index(['auditable_type', 'auditable_id', 'created_at'], 'audits_target_created_idx');
            $table->index(['created_at', 'event'], 'audits_created_event_idx');
        });

        Schema::connection($connection)->create('audit_archives', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('archive_disk');
            $table->string('archive_path');
            $table->string('manifest_path');
            $table->string('checksum', 64);
            $table->unsignedInteger('row_count');
            $table->timestamp('archived_from')->nullable();
            $table->timestamp('archived_to')->nullable();
            $table->timestamp('retention_until')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        $connection = config('audit.drivers.database.connection', config('database.default'));
        $tableName = config('audit.drivers.database.table', 'audits');

        Schema::connection($connection)->dropIfExists('audit_archives');

        Schema::connection($connection)->table($tableName, function (Blueprint $table): void {
            $table->dropIndex('audits_user_event_created_idx');
            $table->dropIndex('audits_target_created_idx');
            $table->dropIndex('audits_created_event_idx');
            $table->dropColumn(['metadata', 'checksum']);
        });
    }
};
