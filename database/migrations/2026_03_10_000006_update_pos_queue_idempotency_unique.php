<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pos_checkout_queues', function (Blueprint $table): void {
            $table->dropUnique('pos_checkout_queues_idempotency_key_unique');
            $table->unique(['pharmacy_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::table('pos_checkout_queues', function (Blueprint $table): void {
            $table->dropUnique('pos_checkout_queues_pharmacy_id_idempotency_key_unique');
            $table->unique('idempotency_key');
        });
    }
};
