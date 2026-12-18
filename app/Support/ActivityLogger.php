<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Pencatat Log Activity (audit trail). Kegagalan mencatat tidak boleh menggagalkan aksi utama. */
class ActivityLogger
{
    public static function log(
        string $action,
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?User $user = null,
        ?string $userLabel = null,
    ): void {
        $user ??= auth()->user();
        $request = request();

        try {
            ActivityLog::create([
                'user_id' => $user?->id,
                'user_label' => Str::limit($userLabel ?? ($user ? "{$user->name} ({$user->username})" : '-'), 145, ''),
                'action' => $action,
                'description' => Str::limit($description, 495),
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'properties' => $properties ?: null,
                'ip_address' => $request?->ip(),
                'user_agent' => Str::limit((string) $request?->userAgent(), 250, ''),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}