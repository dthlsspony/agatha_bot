<?php

namespace App\Filament\Resources\Readings\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReadingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')->label('№')->sortable(),

                TextColumn::make('user.first_name')
                    ->label('Пользователь')
                    ->description(fn ($record) => '@'.($record->user?->username ?? $record->user?->telegram_id ?? '—')),

                TextColumn::make('type')
                    ->label('Тип')
                    ->badge()
                    ->formatStateUsing(fn ($state) => "на {$state} карты"),

                TextColumn::make('question')
                    ->label('Вопрос')
                    ->limit(60)
                    ->placeholder('—'),

                IconColumn::make('explanation_text')
                    ->label('Расшифровка')
                    ->getStateUsing(fn ($record) => $record->explanation_text !== null)
                    ->boolean(),

                TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Тип расклада')
                    ->options([3 => 'На 3 карты', 5 => 'На 5 карт']),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
