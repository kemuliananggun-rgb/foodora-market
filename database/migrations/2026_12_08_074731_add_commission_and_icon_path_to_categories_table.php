<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            if (!Schema::hasColumn('categories', 'icon_path')) {
                $table->string('icon_path')->nullable()->after('icon');
            }
            if (!Schema::hasColumn('categories', 'commission_rate')) {
                $table->decimal('commission_rate', 5, 2)->nullable()->after('icon_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('categories', 'icon_path')) {
                $columns[] = 'icon_path';
            }
            if (Schema::hasColumn('categories', 'commission_rate')) {
                $columns[] = 'commission_rate';
            }
            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};