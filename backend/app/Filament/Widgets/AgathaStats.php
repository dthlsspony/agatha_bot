<?php

namespace App\Filament\Widgets;

use App\Models\Card;
use App\Models\Payment;
use App\Models\Reading;
use App\Models\TelegramUser;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AgathaStats extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        return [
            Stat::make('Пользователей бота', TelegramUser::count())
                ->description('всего в базе')
                ->icon('heroicon-o-users')
                ->color('primary'),

            Stat::make('Активны сегодня', TelegramUser::query()->where('last_active_at', '>=', today())->count())
                ->description('заходили за сегодня')
                ->icon('heroicon-o-bolt')
                ->color('success'),

            Stat::make('Раскладов сегодня', Reading::query()->whereDate('created_at', today())->count())
                ->description('3 и 5 карт суммарно')
                ->icon('heroicon-o-sparkles')
                ->color('warning'),

            Stat::make('Объяснений сгенерировано', Reading::query()->whereNotNull('explanation_text')->count())
                ->description('всего ИИ-толкований')
                ->icon('heroicon-o-chat-bubble-left-ellipsis')
                ->color('info'),

            Stat::make('Выручка (★)', (int) Payment::query()->where('status', Payment::STATUS_PAID)->sum('amount'))
                ->description('оплачено Telegram Stars')
                ->icon('heroicon-o-star')
                ->color('danger'),

            Stat::make('Карт в колоде', Card::query()->where('is_active', true)->count())
                ->description('активных карт')
                ->icon('heroicon-o-photo')
                ->color('gray'),
        ];
    }
}
