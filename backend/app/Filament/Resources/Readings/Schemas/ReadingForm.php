<?php

namespace App\Filament\Resources\Readings\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;

class ReadingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('question')
                    ->label('Вопрос пользователя')
                    ->disabled()
                    ->columnSpanFull(),

                Textarea::make('explanation_text')
                    ->label('ИИ-расшифровка')
                    ->columnSpanFull(),

                Textarea::make('hash')
                    ->label('Хэш колоды')
                    ->disabled()
                    ->columnSpanFull(),
            ]);
    }
}
