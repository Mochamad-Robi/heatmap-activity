<?php

namespace App\Models;

use App\Enums\Role;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * role, dealer_id, is_active sengaja tidak fillable:
     * hanya diatur oleh Super Admin lewat forceFill di Master Role.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'phone',
        'password',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

        public function dealer(): BelongsTo
    {
        return $this->belongsTo(Dealer::class);
    }

    public function canAccessMenu(string $menu): bool
    {
        return $this->is_active && $this->role instanceof Role && $this->role->canAccess($menu);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $letters = array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2));

        return mb_strtoupper(implode('', $letters)) ?: 'U';
    }

    /** Samakan format nomor telepon: hanya angka, awalan 62 diganti 0. */
    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        if ($digits === '') {
            return null;
        }
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        }

        return $digits;
    }

    /** Cari user dari username, email, atau nomor telepon. */
    public static function findForLogin(string $login): ?self
    {
        $login = trim($login);
        $phone = self::normalizePhone($login);

        return static::query()
            ->where('username', $login)
            ->orWhere('email', Str::lower($login))
            ->when($phone !== null && strlen($phone) >= 8, fn ($q) => $q->orWhere('phone', $phone))
            ->first();
    }
}