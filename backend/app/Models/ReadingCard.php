<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReadingCard extends Model
{
    public $timestamps = false; // в таблице нет created_at/updated_at

    protected $fillable = ['reading_id', 'card_id', 'position', 'reversed', 'meaning_snapshot'];

    protected $casts = ['reversed' => 'bool'];

    public function card()
    {
        return $this->belongsTo(Card::class);
    }
}
