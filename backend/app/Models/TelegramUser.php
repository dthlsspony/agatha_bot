<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelegramUser extends Model
{
    protected $fillable = [
        'telegram_id', 'username', 'first_name',
        'daily_card_enabled', 'daily_card_hour', 'stories_enabled',
        'explanations_balance', 'last_active_at',
    ];

    protected $casts = [
        'daily_card_enabled' => 'bool',
        'stories_enabled' => 'bool',
        'last_active_at' => 'datetime',
    ];

    public function readings()
    {
        return $this->hasMany(Reading::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }
}
