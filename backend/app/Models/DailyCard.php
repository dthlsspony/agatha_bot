<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DailyCard extends Model
{
    protected $fillable = ['telegram_user_id', 'card_id', 'date', 'message_snapshot'];

    protected $casts = ['date' => 'date'];

    public function card()
    {
        return $this->belongsTo(Card::class);
    }
}
