<?php

namespace App\Filament\Resources\Cards\Tables;

use App\Models\Card;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CardsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->size(48),

                TextColumn::make('number')->label('№')->sortable(),

                TextColumn::make('name_ru')->label('Карта')->searchable()->sortable(),

                TextColumn::make('name_en')->label('EN')->searchable()->toggleable(),

                TextColumn::make('arcana')
                    ->label('Масть')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'major' => 'Старшие',
                        'wands' => 'Жезлы',
                        'cups' => 'Кубки',
                        'swords' => 'Мечи',
                        'pentacles' => 'Пентакли',
                        default => $state,
                    }),

                TextColumn::make('upright_short')
                    ->label('Прямое')
                    ->limit(50)
                    ->toggleable(),

                IconColumn::make('is_active')
                    ->label('Активна')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('arcana')
                    ->label('Масть')
                    ->options([
                        'major' => 'Старшие арканы',
                        'wands' => 'Жезлы',
                        'cups' => 'Кубки',
                        'swords' => 'Мечи',
                        'pentacles' => 'Пентакли',
                    ]),
                TernaryFilter::make('is_active')->label('Активна'),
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
