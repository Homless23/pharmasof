<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prescription_items', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('prescription_id')
                ->constrained('prescriptions')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('medicine_id')
                ->constrained('medicines')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->unsignedInteger('prescribed_quantity');
            $table->unsignedInteger('dispensed_quantity')->default(0);
            $table->string('dosage_instructions', 255)->nullable();
            $table->timestamps();

            $table->index(['prescription_id', 'medicine_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_items');
    }
};
