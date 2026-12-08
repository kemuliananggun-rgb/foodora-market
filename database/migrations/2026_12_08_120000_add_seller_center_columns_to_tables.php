<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table): void {
                if (!Schema::hasColumn('products', 'min_stock')) {
                    $table->unsignedInteger('min_stock')->default(5);
                }
            });
        }

        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table): void {
                if (!Schema::hasColumn('reviews', 'seller_reply')) {
                    $table->text('seller_reply')->nullable();
                }
                if (!Schema::hasColumn('reviews', 'seller_replied_at')) {
                    $table->timestamp('seller_replied_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('order_complaints')) {
            Schema::table('order_complaints', function (Blueprint $table): void {
                if (!Schema::hasColumn('order_complaints', 'seller_note')) {
                    $table->text('seller_note')->nullable();
                }
                if (!Schema::hasColumn('order_complaints', 'seller_responded_at')) {
                    $table->timestamp('seller_responded_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table): void {
                if (!Schema::hasColumn('shops', 'opening_hours')) {
                    $table->string('opening_hours', 120)->nullable();
                }
                if (!Schema::hasColumn('shops', 'shipping_services')) {
                    $table->json('shipping_services')->nullable();
                }
                if (!Schema::hasColumn('shops', 'is_open')) {
                    $table->boolean('is_open')->default(true);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table): void {
                $cols = array_filter(['opening_hours', 'shipping_services', 'is_open'], fn ($c) => Schema::hasColumn('shops', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('order_complaints')) {
            Schema::table('order_complaints', function (Blueprint $table): void {
                $cols = array_filter(['seller_note', 'seller_responded_at'], fn ($c) => Schema::hasColumn('order_complaints', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('reviews')) {
            Schema::table('reviews', function (Blueprint $table): void {
                $cols = array_filter(['seller_reply', 'seller_replied_at'], fn ($c) => Schema::hasColumn('reviews', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table): void {
                if (Schema::hasColumn('products', 'min_stock')) {
                    $table->dropColumn('min_stock');
                }
            });
        }
    }
};