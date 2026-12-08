<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shops')) {
            Schema::table('shops', function (Blueprint $table) {
                if (!Schema::hasColumn('shops', 'bank_name')) {
                    $table->string('bank_name', 80)->nullable();
                }
                if (!Schema::hasColumn('shops', 'account_number')) {
                    $table->string('account_number', 50)->nullable();
                }
                if (!Schema::hasColumn('shops', 'account_holder')) {
                    $table->string('account_holder', 120)->nullable();
                }
            });
        }

        if (Schema::hasTable('couriers') && DB::table('couriers')->count() === 0) {
            $now = now();
            DB::table('couriers')->insert([
                ['code' => 'jne', 'name' => 'JNE Express', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'jnt', 'name' => 'J&T Express', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'sicepat', 'name' => 'SiCepat', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'anteraja', 'name' => 'AnterAja', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['code' => 'instant', 'name' => 'Kurir Instan / Lokal', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }
    }

    public function down(): void
    {
        //
    }
};