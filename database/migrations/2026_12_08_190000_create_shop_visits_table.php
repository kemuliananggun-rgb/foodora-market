<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('target_type', 16);
            $table->unsignedBigInteger('target_id');
            $table->char('visitor_key', 64);
            $table->timestamp('visited_at');
            $table->timestamps();

            $table->unique(
                ['target_type', 'target_id', 'visitor_key'],
                'shop_visits_target_visitor_unique'
            );
            $table->index(
                ['shop_id', 'target_type', 'visited_at'],
                'shop_visits_shop_type_visited_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_visits');
    }
};
