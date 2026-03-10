<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->boolean('is_lasa')->default(false)->after('reorder_level');
            $table->string('lasa_warning')->nullable()->after('is_lasa');
            $table->string('image_url')->nullable()->after('lasa_warning');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['is_lasa', 'lasa_warning', 'image_url']);
        });
    }
};
