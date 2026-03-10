<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->dropUnique('prescriptions_prescription_number_unique');
            $table->unique(['pharmacy_id', 'prescription_number']);
        });
    }

    public function down(): void
    {
        Schema::table('prescriptions', function (Blueprint $table): void {
            $table->dropUnique('prescriptions_pharmacy_id_prescription_number_unique');
            $table->unique('prescription_number');
        });
    }
};
