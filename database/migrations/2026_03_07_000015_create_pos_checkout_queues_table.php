<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_checkout_queues', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('idempotency_key', 80)->unique();
            $table->foreignId('queued_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->json('payload');
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->foreignId('sale_id')
                ->nullable()
                ->constrained('sales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'idx_pos_queue_status_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_checkout_queues');
    }
};
