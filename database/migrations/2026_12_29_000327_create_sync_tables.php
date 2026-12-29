<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('produtos', function (Blueprint $table): void {
            $table->boolean('sync_conflict')->default(false);
        });

        Schema::create('sync_outbox', function (Blueprint $table): void {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('entity', 30);
            $table->unsignedBigInteger('local_id');
            $table->string('action', 10);
            $table->json('payload')->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->index(['sent_at', 'id']);
        });

        Schema::create('sync_receipts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('store_id');
            $table->uuid('event_id');
            $table->timestamps();
            $table->unique(['store_id', 'event_id']);
        });

        Schema::create('sync_records', function (Blueprint $table): void {
            $table->id();
            $table->uuid('store_id');
            $table->string('entity', 30);
            $table->unsignedBigInteger('local_id');
            $table->unsignedBigInteger('remote_id');
            $table->decimal('source_stock', 10, 3)->nullable();
            $table->timestamps();
            $table->unique(['store_id', 'entity', 'local_id']);
            $table->unique(['store_id', 'entity', 'remote_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_records');
        Schema::dropIfExists('sync_receipts');
        Schema::dropIfExists('sync_outbox');

        Schema::table('produtos', function (Blueprint $table): void {
            $table->dropColumn('sync_conflict');
        });
    }
};
