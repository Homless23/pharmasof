<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescriptions', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('prescription_number', 40)->unique();
            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('prescribed_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->foreignId('dispensed_sale_id')
                ->nullable()
                ->constrained('sales')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->date('prescribed_on');
            $table->date('valid_until')->nullable();
            $table->enum('status', ['pending', 'partially_dispensed', 'dispensed', 'cancelled'])
                ->default('pending');
            $table->text('diagnosis_notes')->nullable();
            $table->text('instructions')->nullable();
            $table->timestamps();

            $table->index('patient_id');
            $table->index('prescribed_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};
