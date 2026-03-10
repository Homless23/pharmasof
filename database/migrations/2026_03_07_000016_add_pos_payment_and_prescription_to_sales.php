<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->enum('payment_method', ['cash', 'card', 'mobile', 'credit'])->default('cash')->after('status');
            $table->decimal('paid_amount', 12, 2)->default(0)->after('payment_method');
            $table->decimal('change_amount', 12, 2)->default(0)->after('paid_amount');
            $table->foreignId('prescription_id')
                ->nullable()
                ->after('patient_id')
                ->constrained('prescriptions')
                ->cascadeOnUpdate()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('prescription_id');
            $table->dropColumn(['payment_method', 'paid_amount', 'change_amount']);
        });
    }
};
