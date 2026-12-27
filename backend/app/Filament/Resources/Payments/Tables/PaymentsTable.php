<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Models\Payment;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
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

                TextColumn::make('amount')
                    ->label('Сумма')
                    ->badge()
                    ->color('warning')
                    ->formatStateUsing(fn ($state) => $state.' ★'),

                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => match ($state) {
                        Payment::STATUS_PENDING => 'ожидание',
                        Payment::STATUS_PAID => 'оплачен',
                        Payment::STATUS_REFUNDED => 'возврат',
                        default => $state,
                    })
                    ->color(fn (string $state) => match ($state) {
                        Payment::STATUS_PENDING => 'gray',
                        Payment::STATUS_PAID => 'success',
                        Payment::STATUS_REFUNDED => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('telegram_payment_charge_id')
                    ->label('Charge ID')
                    ->limit(30)
                    ->toggleable(),

                TextColumn::make('created_at')->label('Создан')->dateTime('d.m.Y H:i'),
                TextColumn::make('paid_at')->label('Оплачен')->dateTime('d.m.Y H:i')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        Payment::STATUS_PENDING => 'ожидание',
                        Payment::STATUS_PAID => 'оплачен',
                        Payment::STATUS_REFUNDED => 'возврат',
                    ]),
            ]);
    }
}
