<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table): void {
            $table->boolean('tax_exempt')->default(false)->after('line_discount');
            $table->decimal('line_tax', 12, 2)->default(0)->after('tax_exempt');
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table): void {
            $table->dropColumn(['tax_exempt', 'line_tax']);
        });
    }
};
