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
            $table->dropUnique('sales_sale_number_unique');
            $table->unique(['pharmacy_id', 'sale_number']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropUnique('sales_pharmacy_id_sale_number_unique');
            $table->unique('sale_number');
        });
    }
};
