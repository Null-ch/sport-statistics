<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Player extends Model
{
    use HasFactory;

    protected $fillable = [
        'first_name',
        'last_name',
        'nickname',
        'birth_date',
        'gender',
        'telegram_id',
        'phone',
        'email',
        'avatar',
        'bio',
        'preferences',
        'is_active',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'preferences' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Получить полное имя игрока
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Получить возраст игрока
     */
    public function getAgeAttribute(): ?int
    {
        if (!$this->birth_date) {
            return null;
        }
        return $this->birth_date->age;
    }

    /**
     * Scope для активных игроков
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope для поиска по имени
     */
    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('first_name', 'like', "%{$search}%")
              ->orWhere('last_name', 'like', "%{$search}%")
              ->orWhere('nickname', 'like', "%{$search}%");
        });
    }
} 