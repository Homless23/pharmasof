<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_contacts', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('name', 150);
            $table->enum('type', ['supplier', 'customer', 'doctor', 'other'])->default('other');
            $table->string('phone', 40)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('address', 255)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['pharmacy_id', 'type']);
            $table->index(['pharmacy_id', 'name']);
        });

        Schema::create('internal_notifications', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnUpdate()->restrictOnDelete();
            $table->string('title', 180);
            $table->text('message');
            $table->enum('severity', ['info', 'warning', 'critical'])->default('info');
            $table->boolean('is_read')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->foreignId('read_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['pharmacy_id', 'is_read', 'severity']);
        });

        Schema::create('vendor_chats', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->foreignId('pharmacy_id')->constrained('pharmacies')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->cascadeOnUpdate()->nullOnDelete();
            $table->enum('direction', ['outbound', 'inbound'])->default('outbound');
            $table->string('subject', 180)->nullable();
            $table->text('message');
            $table->foreignId('sent_by')->nullable()->constrained('users')->cascadeOnUpdate()->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['pharmacy_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendor_chats');
        Schema::dropIfExists('internal_notifications');
        Schema::dropIfExists('business_contacts');
    }
};
