<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (!Schema::hasColumn('orders', 'voucher_id')) {
                $table->foreignId('voucher_id')
                    ->nullable()
                    ->after('grand_total')
                    ->constrained('vouchers')
                    ->nullOnDelete();
            }

            if (!Schema::hasColumn('orders', 'voucher_code')) {
                $table->string('voucher_code', 50)
                    ->nullable()
                    ->after('voucher_id');
            }

            if (!Schema::hasColumn('orders', 'discount_amount')) {
                $table->unsignedBigInteger('discount_amount')
                    ->default(0)
                    ->after('voucher_code');
            }

            if (!Schema::hasColumn('orders', 'service_fee')) {
                $table->unsignedBigInteger('service_fee')
                    ->default(0)
                    ->after('discount_amount');
            }

            if (!Schema::hasColumn('orders', 'payment_expires_at')) {
                $table->timestamp('payment_expires_at')
                    ->nullable()
                    ->after('payment_status');
            }

            if (!Schema::hasColumn('orders', 'stock_restored_at')) {
                $table->timestamp('stock_restored_at')
                    ->nullable()
                    ->after('payment_expires_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            if (Schema::hasColumn('orders', 'voucher_id')) {
                $table->dropConstrainedForeignId('voucher_id');
            }

            $cols = array_filter(
                ['voucher_code', 'discount_amount', 'service_fee', 'payment_expires_at', 'stock_restored_at'],
                fn ($col) => Schema::hasColumn('orders', $col)
            );

            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
