<?php

namespace App\Services;

use RuntimeException;

/**
 * Валидация Telegram Mini App initData (HMAC-SHA256 с ключом "WebAppData").
 * https://core.telegram.org/bots/webapps#validating-data-received-via-the-mini-app
 */
class TelegramInitDataService
{
    private const MAX_AGE_SECONDS = 86400;

    private string $botToken;

    public function __construct()
    {
        $this->botToken = (string) config('services.telegram.bot_token');
    }

    /**
     * @return array{telegram_id: int, username: ?string, first_name: ?string}
     */
    public function validate(string $initData): array
    {
        $params = [];
        parse_str($initData, $params);

        $hash = $params['hash'] ?? null;
        if (! is_string($hash) || $hash === '') {
            throw new RuntimeException('initData: отсутствует hash');
        }

        $authDate = (int) ($params['auth_date'] ?? 0);
        if ($authDate === 0 || abs(time() - $authDate) > self::MAX_AGE_SECONDS) {
            throw new RuntimeException('initData: устарел');
        }

        // По документации в data-check-string входят ВСЕ полученные поля, кроме
        // hash и signature — включая поля с пустыми значениями. Не фильтруем.
        $dataCheckString = collect($params)
            ->except(['hash', 'signature'])
            ->map(fn ($v, $k) => $k.'='.$v)
            ->sortKeys()
            ->values()
            ->implode("\n");

        // По документации Telegram: secret_key = HMAC_SHA256(key="WebAppData", message=bot_token),
        // hash = HMAC_SHA256(key=secret_key, message=data-check-string).
        // В PHP hash_hmac(algo, data, key): message первым, ключ вторым.
        $secretKey = hash_hmac('sha256', $this->botToken, 'WebAppData', binary: true);
        $calculated = bin2hex(hash_hmac('sha256', $dataCheckString, $secretKey, binary: true));

        if (! hash_equals($calculated, $hash)) {
            // ВРЕМЕННАЯ диагностика несовпадения подписи — удалить после разбора
            \Illuminate\Support\Facades\Log::warning('initData signature mismatch', [
                'data_check_string' => $dataCheckString,
                'hash_received' => $hash,
                'hash_calculated' => $calculated,
                'token_len' => strlen($this->botToken),
            ]);

            throw new RuntimeException('initData: подпись не совпадает');
        }

        $user = json_decode($params['user'] ?? '{}', true);
        $telegramId = (int) ($user['id'] ?? 0);
        if ($telegramId <= 0) {
            throw new RuntimeException('initData: нет пользователя');
        }

        return [
            'telegram_id' => $telegramId,
            'username' => $user['username'] ?? null,
            'first_name' => $user['first_name'] ?? null,
        ];
    }
}
