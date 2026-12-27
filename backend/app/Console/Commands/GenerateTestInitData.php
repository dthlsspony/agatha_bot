<?php

namespace App\Console\Commands;

use App\Services\TelegramInitDataService;
use Illuminate\Console\Command;

/**
 * DEV ONLY: печатает валидный Telegram initData для тестов миниаппа вне Telegram.
 * Запрещён в production.
 */
class GenerateTestInitData extends Command
{
    protected $signature = 'agatha:test-initdata
        {--telegram-id=42 : Telegram id пользователя}
        {--username=testuser : username}
        {--first-name=Тест : имя}';

    protected $description = 'Сгенерировать тестовый initData для миниаппа (только вне production)';

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Команда запрещена в production.');

            return self::FAILURE;
        }

        $botToken = (string) config('services.telegram.bot_token');
        if ($botToken === '') {
            $this->error('TELEGRAM_BOT_TOKEN не задан — подпись будет невалидной для реального бота (для локальных тестов достаточно).');
        }

        $params = [
            'auth_date' => (string) time(),
            'query_id' => 'AAF'.dechex(time()),
            'user' => json_encode([
                'id' => (int) $this->option('telegram-id'),
                'first_name' => (string) $this->option('first-name'),
                'username' => (string) $this->option('username'),
            ], JSON_UNESCAPED_UNICODE),
        ];

        $dataCheckString = collect($params)->sortKeys()->map(fn ($v, $k) => $k.'='.$v)->values()->implode("\n");
        // Тот же вывод секрета, что и в TelegramInitDataService (message=токен, key="WebAppData")
        $secretKey = hash_hmac('sha256', $botToken, 'WebAppData', binary: true);
        $params['hash'] = bin2hex(hash_hmac('sha256', $dataCheckString, $secretKey, binary: true));

        $initData = collect($params)->map(fn ($v, $k) => $k.'='.rawurlencode((string) $v))->implode('&');

        $this->info('Вставьте в браузерную консоль миниаппа:');
        $this->line("localStorage.setItem('testInitData', '".addslashes($initData)."');");
        $this->line('Или в заголовок X-Telegram-Init-Data для curl.');
        $this->newLine();
        $this->line($initData);

        return self::SUCCESS;
    }
}
