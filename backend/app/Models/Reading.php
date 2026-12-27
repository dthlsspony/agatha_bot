<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reading extends Model
{
    protected $fillable = [
        'telegram_user_id', 'type', 'question', 'hash',
        'explanation_text', 'explanation_generated_at',
    ];

    protected $casts = [
        'explanation_generated_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(TelegramUser::class, 'telegram_user_id');
    }

    public function cards()
    {
        return $this->hasMany(ReadingCard::class)->orderBy('position');
    }
}
