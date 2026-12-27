<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Card extends Model
{
    protected $fillable = [
        'number', 'slug', 'name_ru', 'name_en', 'arcana', 'rank',
        'image_path', 'upright_short', 'reversed_short',
        'daily_message', 'story', 'keywords', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'bool',
    ];

    /** URL изображения карты (статику отдаёт Caddy из storage). */
    public function imageUrl(): string
    {
        return $this->image_path ? '/storage/'.$this->image_path : '/miniapp/placeholder.svg';
    }

    /** Краткое значение с учётом ориентации. */
    public function shortMeaning(bool $reversed): string
    {
        return $reversed ? $this->reversed_short : $this->upright_short;
    }
}
