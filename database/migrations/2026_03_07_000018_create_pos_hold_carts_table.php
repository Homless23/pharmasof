<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_hold_carts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('hold_number', 40)->unique();
            $table->foreignId('held_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->nullOnDelete();
            $table->string('label', 120)->nullable();
            $table->json('payload');
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_hold_carts');
    }
};
