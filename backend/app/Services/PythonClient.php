<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** HTTP-клиент к Python-сервису (движок раскладов, ИИ, Telegram-инвойсы). */
class PythonClient
{
    private function base(): string
    {
        return rtrim(config('services.python.url'), '/');
    }

    private function token(): string
    {
        return (string) config('services.python.token');
    }

    private function post(string $path, array $payload, int $timeout = 90): array
    {
        $response = Http::withToken($this->token())
            ->timeout($timeout)
            ->post($this->base().$path, $payload);

        if ($response->failed()) {
            throw new RuntimeException(
                "Python service {$path} failed: HTTP {$response->status()} ".$response->body()
            );
        }

        return $response->json() ?? [];
    }

    /** Расклад на N карт: детерминированная колода по (telegram_id, дата, тип, вопрос). */
    public function reading(int $telegramId, int $type, string $question = ''): array
    {
        return $this->post('/internal/reading', [
            'telegram_id' => $telegramId,
            'type' => $type,
            'question' => $question,
        ]);
    }

    /** Карта дня. */
    public function cardOfDay(int $telegramId): array
    {
        return $this->post('/internal/card-of-day', [
            'telegram_id' => $telegramId,
        ]);
    }

    /** ИИ-объяснение расклада (GigaChat). Долгий вызов. */
    public function explanation(string $question, array $cards): array
    {
        return $this->post('/internal/explanation', [
            'question' => $question,
            'cards' => $cards,
        ], timeout: 180);
    }

    /** Ссылка на инвойс Telegram Stars за одно объяснение. */
    public function invoiceLink(int $telegramId, int $priceStars, string $payload): array
    {
        return $this->post('/internal/invoice-link', [
            'telegram_id' => $telegramId,
            'price_stars' => $priceStars,
            'payload' => $payload,
        ]);
    }

    public static function isConfigured(): bool
    {
        return (bool) config('services.python.url');
    }
}
