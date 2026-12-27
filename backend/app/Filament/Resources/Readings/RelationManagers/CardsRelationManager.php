<?php

namespace App\Filament\Resources\Readings\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CardsRelationManager extends RelationManager
{
    protected static string $relationship = 'cards';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('position')
            ->columns([
                TextColumn::make('position')
                    ->label('Позиция')
                    ->formatStateUsing(fn ($state) => (string) $state),

                ImageColumn::make('card.image_path')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->size(56),

                TextColumn::make('card.name_ru')->label('Карта'),

                IconColumn::make('reversed')
                    ->label('Перевёрнута')
                    ->boolean(),

                TextColumn::make('meaning_snapshot')
                    ->label('Показанное значение')
                    ->limit(80),
            ]);
    }
}
