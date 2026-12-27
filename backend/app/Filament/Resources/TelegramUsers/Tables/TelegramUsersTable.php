<?php

namespace App\Filament\Resources\TelegramUsers\Tables;

use App\Models\TelegramUser;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class TelegramUsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('telegram_id')->label('Telegram ID')->searchable(),
                TextColumn::make('first_name')->label('Имя'),
                TextColumn::make('username')->label('Username'),
                TextColumn::make('explanations_balance')->label('Баланс ★-объяснений')->badge(),
                IconColumn::make('daily_card_enabled')->label('Карта дня')->boolean(),
                TextColumn::make('daily_card_hour')->label('Час')->formatStateUsing(fn ($state) => sprintf('%02d:00', $state)),
                IconColumn::make('stories_enabled')->label('Истории')->boolean(),
                TextColumn::make('last_active_at')->label('Активность')->since()->sortable(),
                TextColumn::make('created_at')->label('Регистрация')->date('d.m.Y')->toggleable(),
            ])
            ->filters([
                TernaryFilter::make('daily_card_enabled')->label('Карта дня включена'),
                TernaryFilter::make('stories_enabled')->label('Истории включены'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
