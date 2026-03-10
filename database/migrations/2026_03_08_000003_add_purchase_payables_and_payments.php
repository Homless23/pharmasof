<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->decimal('paid_total', 12, 2)->default(0)->after('total');
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid')->after('paid_total');
        });

        Schema::create('purchase_payments', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnUpdate()->cascadeOnDelete();
            $table->foreignId('supplier_id')->constrained('suppliers')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('paid_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->enum('payment_method', ['cash', 'bank', 'card', 'mobile', 'other'])->default('cash');
            $table->date('paid_at');
            $table->string('reference_no', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['pharmacy_id', 'supplier_id', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_payments');
        Schema::table('purchase_orders', function (Blueprint $table): void {
            $table->dropColumn(['paid_total', 'payment_status']);
        });
    }
};
