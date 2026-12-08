<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                if (!Schema::hasColumn('users', 'is_blocked')) {
                    $table->boolean('is_blocked')->default(false);
                }
                if (!Schema::hasColumn('users', 'blocked_at')) {
                    $table->timestamp('blocked_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table): void {
                if (!Schema::hasColumn('shops', 'ktp_photo_path')) {
                    $table->string('ktp_photo_path')->nullable();
                }
                if (!Schema::hasColumn('shops', 'business_doc_path')) {
                    $table->string('business_doc_path')->nullable();
                }
                if (!Schema::hasColumn('shops', 'primary_category_id')) {
                    $table->foreignId('primary_category_id')
                        ->nullable()
                        ->constrained('categories')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('shops', 'verification_note')) {
                    $table->text('verification_note')->nullable();
                }
                if (!Schema::hasColumn('shops', 'verified_at')) {
                    $table->timestamp('verified_at')->nullable();
                }
                if (!Schema::hasColumn('shops', 'balance')) {
                    $table->unsignedBigInteger('balance')->default(0);
                }
            });
        }

        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table): void {
                if (!Schema::hasColumn('categories', 'icon_path')) {
                    $table->string('icon_path')->nullable();
                }
                if (!Schema::hasColumn('categories', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->nullable();
                }
            });
        }

        if (Schema::hasTable('shop_orders')) {
            Schema::table('shop_orders', function (Blueprint $table): void {
                if (!Schema::hasColumn('shop_orders', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->default(0);
                }
                if (!Schema::hasColumn('shop_orders', 'commission_amount')) {
                    $table->unsignedBigInteger('commission_amount')->default(0);
                }
                if (!Schema::hasColumn('shop_orders', 'seller_earnings')) {
                    $table->unsignedBigInteger('seller_earnings')->default(0);
                }
                if (!Schema::hasColumn('shop_orders', 'commission_settled_at')) {
                    $table->timestamp('commission_settled_at')->nullable();
                }
            });
        }

        if (Schema::hasTable('order_complaints')) {
            Schema::table('order_complaints', function (Blueprint $table): void {
                if (!Schema::hasColumn('order_complaints', 'refunded_amount')) {
                    $table->unsignedBigInteger('refunded_amount')->default(0);
                }
                if (!Schema::hasColumn('order_complaints', 'handled_by')) {
                    $table->foreignId('handled_by')
                        ->nullable()
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('order_complaints', 'handled_at')) {
                    $table->timestamp('handled_at')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('order_complaints')) {
            Schema::table('order_complaints', function (Blueprint $table): void {
                if (Schema::hasColumn('order_complaints', 'handled_by')) {
                    $table->dropConstrainedForeignId('handled_by');
                }
                $cols = array_filter(['refunded_amount', 'handled_at'], fn ($c) => Schema::hasColumn('order_complaints', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('shop_orders')) {
            Schema::table('shop_orders', function (Blueprint $table): void {
                $cols = array_filter(['commission_rate', 'commission_amount', 'seller_earnings', 'commission_settled_at'], fn ($c) => Schema::hasColumn('shop_orders', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('categories')) {
            Schema::table('categories', function (Blueprint $table): void {
                $cols = array_filter(['icon_path', 'commission_rate'], fn ($c) => Schema::hasColumn('categories', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table): void {
                if (Schema::hasColumn('shops', 'primary_category_id')) {
                    $table->dropConstrainedForeignId('primary_category_id');
                }
                $cols = array_filter(['ktp_photo_path', 'business_doc_path', 'verification_note', 'verified_at', 'balance'], fn ($c) => Schema::hasColumn('shops', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table): void {
                $cols = array_filter(['is_blocked', 'blocked_at'], fn ($c) => Schema::hasColumn('users', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};