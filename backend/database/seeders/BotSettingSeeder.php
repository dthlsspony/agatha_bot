<?php

namespace Database\Seeders;

use App\Models\BotSetting;
use Illuminate\Database\Seeder;

class BotSettingSeeder extends Seeder
{
    public function run(): void
    {
        BotSetting::current();

        $this->command?->info('Настройки бота готовы.');
    }
}
