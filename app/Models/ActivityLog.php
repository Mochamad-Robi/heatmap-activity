<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'login' => 'Login',
        'login_gagal' => 'Login gagal',
        'logout' => 'Logout',
        'create' => 'Tambah data',
        'update' => 'Ubah data',
        'delete' => 'Hapus data',
        'import' => 'Impor data',
        'export' => 'Ekspor data',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }
}