<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Throwable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    private array $_roleCache = [];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'pharmacy_id',
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'role_user');
    }

    public function pharmacy(): BelongsTo
    {
        return $this->belongsTo(Pharmacy::class);
    }

    public function hasRole(string $roleName): bool
    {
        if (! isset($this->_roleCache[$roleName])) {
            $this->_roleCache[$roleName] = $this->roles()
                ->where('name', $roleName)
                ->exists();
        }

        return $this->_roleCache[$roleName];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (! empty($user->pharmacy_id)) {
                return;
            }

            try {
                $default = \App\Models\Pharmacy::query()->value('id');
                if ($default) {
                    $user->pharmacy_id = (int) $default;
                }
            } catch (Throwable) {
                // Ignore when pharmacies table is not available yet.
            }
        });
    }
}
