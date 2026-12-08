<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table) {
                if (!Schema::hasColumn('categories', 'icon_path')) {
                    $table->string('icon_path')->nullable();
                }
                if (!Schema::hasColumn('categories', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->nullable();
                }
            });
        }

        if (Schema::hasTable('shop_orders')) {
            Schema::table('shop_orders', function (Blueprint $table) {
                if (!Schema::hasColumn('shop_orders', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->default(0);
                }
                if (!Schema::hasColumn('shop_orders', 'commission_amount')) {
                    $table->unsignedBigInteger('commission_amount')->default(0);
                }
                if (!Schema::hasColumn('shop_orders', 'commission_settled_at')) {
                    $table->timestamp('commission_settled_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        //
    }
};