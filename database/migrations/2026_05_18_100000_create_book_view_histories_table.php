<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_view_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('book_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at');
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'viewed_at']);
            $table->index(['book_id', 'viewed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_view_histories');
    }
};
