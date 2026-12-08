<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_webhook_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('invoice_number', 100);
            $table->string('transaction_id', 120)->nullable();
            $table->string('transaction_status', 50);
            $table->string('status_code', 20)->nullable();
            $table->string('gross_amount', 50)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->string('idempotency_key', 191)->unique();
            $table->json('payload')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_webhook_logs');
    }
};
