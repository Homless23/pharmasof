<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacies', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 150);
            $table->string('code', 40)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('pharmacies')->insert([
            'name' => 'Default Pharmacy',
            'code' => 'MAIN',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $pharmacyId = (int) DB::table('pharmacies')->value('id');

        $tenantTables = [
            'users',
            'medicines',
            'batches',
            'sales',
            'patients',
            'prescriptions',
            'settings',
            'refunds',
            'pos_checkout_queues',
            'pos_hold_carts',
            'activity_logs',
        ];

        foreach ($tenantTables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->unsignedBigInteger('pharmacy_id')->nullable()->after('id');
            });
        }

        foreach ($tenantTables as $table) {
            DB::table($table)->update(['pharmacy_id' => $pharmacyId]);
        }

        foreach ($tenantTables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->index('pharmacy_id');
                $blueprint->foreign('pharmacy_id')->references('id')->on('pharmacies')->cascadeOnUpdate()->restrictOnDelete();
            });
        }

        Schema::table('settings', function (Blueprint $table): void {
            $table->dropUnique('settings_key_unique');
            $table->unique(['pharmacy_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropUnique('settings_pharmacy_id_key_unique');
            $table->unique('key');
        });

        $tenantTables = [
            'users',
            'medicines',
            'batches',
            'sales',
            'patients',
            'prescriptions',
            'settings',
            'refunds',
            'pos_checkout_queues',
            'pos_hold_carts',
            'activity_logs',
        ];

        foreach ($tenantTables as $table) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropForeign(['pharmacy_id']);
                $blueprint->dropIndex(['pharmacy_id']);
                $blueprint->dropColumn('pharmacy_id');
            });
        }

        Schema::dropIfExists('pharmacies');
    }
};
