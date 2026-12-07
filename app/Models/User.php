<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'password_plain',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'password_plain',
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

    public function getRoleLabelAttribute(): string
    {
        return self::labelForRole($this->role);
    }

    /**
     * Nombre visible de un rol. La clave interna ('tecnico', etc.) no cambia.
     */
    public static function labelForRole(?string $role): string
    {
        return match ($role) {
            'admin' => 'Administrador',
            'tecnico' => 'Soporte Técnico',
            'pagos' => 'Pagos',
            'contrataciones' => 'Contrataciones',
            null, '' => 'Tipo de usuario no definido',
            default => ucfirst(str_replace('_', ' ', (string) $role)),
        };
    }
}
