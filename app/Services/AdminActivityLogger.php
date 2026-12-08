<?php

namespace App\Services;

use App\Models\AdminActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminActivityLogger
{
    public static function log(
        string $action,
        string $description,
        ?Model $target = null,
        array $metadata = []
    ): void {
        if (!Auth::check() || !Schema::hasTable('admin_activity_logs')) {
            return;
        }

        AdminActivityLog::create([
            'admin_id' => Auth::id(),
            'action' => $action,
            'target_type' => $target ? $target::class : null,
            'target_id' => $target?->getKey(),
            'description' => $description,
            'metadata' => $metadata,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
