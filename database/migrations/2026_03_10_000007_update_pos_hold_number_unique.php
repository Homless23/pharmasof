<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_hold_carts', function (Blueprint $table): void {
            $table->dropUnique('pos_hold_carts_hold_number_unique');
            $table->unique(['pharmacy_id', 'hold_number']);
        });
    }

    public function down(): void
    {
        Schema::table('pos_hold_carts', function (Blueprint $table): void {
            $table->dropUnique('pos_hold_carts_pharmacy_id_hold_number_unique');
            $table->unique('hold_number');
        });
    }
};
