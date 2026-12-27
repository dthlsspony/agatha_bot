<?php

namespace App\Filament\Resources\Cards\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class CardForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('number')
                    ->label('Номер (1–78)')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(78)
                    ->unique(ignoreRecord: true),

                TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->unique(ignoreRecord: true),

                TextInput::make('name_ru')
                    ->label('Название (рус.)')
                    ->required(),

                TextInput::make('name_en')
                    ->label('Название (англ.)')
                    ->required(),

                Select::make('arcana')
                    ->label('Масть')
                    ->options([
                        'major' => 'Старшие арканы',
                        'wands' => 'Жезлы',
                        'cups' => 'Кубки',
                        'swords' => 'Мечи',
                        'pentacles' => 'Пентакли',
                    ])
                    ->required(),

                TextInput::make('rank')
                    ->label('Ранг (для младших)')
                    ->placeholder('ace, 2…10, page, knight, queen, king'),

                FileUpload::make('image_path')
                    ->label('Изображение')
                    ->disk('public')
                    ->directory('cards')
                    ->image()
                    ->imagePreviewHeight('220'),

                Textarea::make('upright_short')
                    ->label('Кратко: прямое')
                    ->required()
                    ->columnSpanFull(),

                Textarea::make('reversed_short')
                    ->label('Кратко: перевёрнутое')
                    ->required()
                    ->columnSpanFull(),

                Textarea::make('daily_message')
                    ->label('Посыл дня')
                    ->required()
                    ->columnSpanFull(),

                Textarea::make('story')
                    ->label('История (для рассылки)')
                    ->required()
                    ->columnSpanFull(),

                TextInput::make('keywords')
                    ->label('Ключевые слова (для ИИ)')
                    ->required()
                    ->columnSpanFull(),

                Toggle::make('is_active')
                    ->label('Активна')
                    ->default(true),
            ]);
    }
}
