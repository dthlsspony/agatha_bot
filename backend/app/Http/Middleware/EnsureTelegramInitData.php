<?php

namespace App\Http\Middleware;

use App\Models\TelegramUser;
use App\Services\TelegramInitDataService;
use Closure;
use Illuminate\Http\Request;
use Throwable;

/** Проверяет X-Telegram-Init-Data и кладёт TelegramUser в атрибуты запроса. */
class EnsureTelegramInitData
{
    public function __construct(private readonly TelegramInitDataService $validator)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        $initData = (string) $request->header('X-Telegram-Init-Data', '');
        if ($initData === '') {
            $initData = (string) ($request->query('tgWebAppData') ?? '');
        }
        if ($initData === '' && $request->bearerToken() !== null) {
            $initData = (string) $request->bearerToken();
        }

        // ВРЕМЕННАЯ диагностика: сырой initData с клиента — удалить после разбора
        \Illuminate\Support\Facades\Log::warning('initData raw', [
            'len' => strlen($initData),
            'head' => substr($initData, 0, 700),
        ]);

        try {
            $userData = $this->validator->validate($initData);
        } catch (Throwable $e) {
            return response()->json(['error' => 'unauthorized', 'detail' => $e->getMessage()], 401);
        }

        $user = TelegramUser::query()->firstOrCreate(
            ['telegram_id' => $userData['telegram_id']],
            ['daily_card_hour' => (int) env('DAILY_CARD_DEFAULT_HOUR', 9)]
        );

        $user->fill([
            'username' => $userData['username'],
            'first_name' => $userData['first_name'],
        ]);
        if ($user->last_active_at === null || $user->last_active_at->lt(now()->subMinutes(5))) {
            $user->last_active_at = now();
        }
        $user->save();

        $request->attributes->set('tg_user', $user);

        return $next($request);
    }
}
