<?php

namespace Database\Seeders;

use App\Models\BotSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class BotSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = BotSetting::current();

        // Системный промпт сеется из database/content/system-prompt.txt
        // только если поле ещё пустое (null) — админские правки не перезаписываются.
        // Пустая строка в админке = «использовать встроенный промпт» (fallback в ai.py).
        if ($settings->system_prompt === null) {
            $file = database_path('content/system-prompt.txt');

            if (File::exists($file)) {
                $settings->system_prompt = trim(File::get($file));
                $settings->save();

                $this->command?->info('Системный промпт загружен из сида.');
            }
        }

        $this->command?->info('Настройки бота готовы.');
    }
}
