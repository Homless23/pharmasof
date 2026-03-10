<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE sales
            MODIFY COLUMN payment_method ENUM(
                'cash',
                'card',
                'mobile',
                'credit',
                'esewa',
                'bank_transfer'
            ) NOT NULL DEFAULT 'cash'
        ");

        DB::statement("
            ALTER TABLE sale_payments
            MODIFY COLUMN payment_method ENUM(
                'cash',
                'card',
                'mobile',
                'credit',
                'esewa',
                'bank_transfer'
            ) NOT NULL DEFAULT 'cash'
        ");
    }

    public function down(): void
    {
        // No-op: original enum definition is not known exactly.
        // This migration can be reversed manually if needed.
    }
};

