<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('sale_id')
                ->constrained('sales')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('processed_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->decimal('total_amount', 12, 2);
            $table->string('reason', 255)->nullable();
            $table->timestamps();

            $table->index('sale_id');
        });

        Schema::create('refund_items', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('refund_id')
                ->constrained('refunds')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('sale_item_id')
                ->constrained('sale_items')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('batch_id')
                ->constrained('batches')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_items');
        Schema::dropIfExists('refunds');
    }
};
