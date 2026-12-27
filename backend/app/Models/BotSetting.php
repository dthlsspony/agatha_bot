<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BotSetting extends Model
{
    protected $fillable = [
        'price_explanation_stars', 'story_interval_days', 'stories_enabled',
        'daily_card_default_hour', 'daily_greeting', 'system_prompt',
    ];

    protected $casts = ['stories_enabled' => 'bool'];

    /** Единственная строка настроек, создаётся при первом обращении. */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'price_explanation_stars' => (int) env('EXPLANATION_PRICE_STARS', 25),
            'story_interval_days' => (int) env('STORY_INTERVAL_DAYS', 3),
            'stories_enabled' => true,
            'daily_card_default_hour' => (int) env('DAILY_CARD_DEFAULT_HOUR', 9),
        ]);
    }
}
