<?php

namespace App\Filament\Resources\TelegramUsers\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TelegramUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('telegram_id')->label('Telegram ID')->disabled(),
                TextInput::make('username')->label('Username')->disabled(),
                TextInput::make('first_name')->label('Имя')->disabled(),

                TextInput::make('explanations_balance')
                    ->label('Баланс объяснений')
                    ->numeric()
                    ->minValue(0)
                    ->required(),

                Toggle::make('daily_card_enabled')->label('Карта дня включена'),
                Select::make('daily_card_hour')
                    ->label('Час карты дня')
                    ->options(array_combine(range(0, 23), array_map(fn ($h) => sprintf('%02d:00', $h), range(0, 23)))),
                Toggle::make('stories_enabled')->label('Истории карт включены'),
            ]);
    }
}
