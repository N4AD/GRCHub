<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'department', 'can_be_assigned'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed', 'can_be_assigned' => 'boolean'];
    }

    public function isGrc(): bool
    {
        return $this->role === 'grc';
    }

    public function getInitialsAttribute(): string
    {
        return collect(preg_split('/\s+/u', trim($this->name)))->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))->join('');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }
}
