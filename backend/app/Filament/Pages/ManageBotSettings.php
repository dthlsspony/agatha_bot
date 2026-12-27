<?php

namespace App\Filament\Pages;

use App\Models\BotSetting;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Schema $form
 */
class ManageBotSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $navigationLabel = 'Настройки бота';

    public static function getNavigationSort(): ?int
    {
        return 99;
    }

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(BotSetting::current()->attributesToArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('price_explanation_stars')
                    ->label('Цена объяснения (★)')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(10000)
                    ->required(),

                TextInput::make('story_interval_days')
                    ->label('Период историй (дней)')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(30)
                    ->required(),

                Toggle::make('stories_enabled')
                    ->label('Рассылка историй включена'),

                Select::make('daily_card_default_hour')
                    ->label('Час карты дня по умолчанию')
                    ->options(array_combine(range(0, 23), array_map(fn ($h) => sprintf('%02d:00', $h), range(0, 23))))
                    ->required(),

                Textarea::make('daily_greeting')
                    ->label('Вступление к карте дня')
                    ->placeholder('Доброе утро! Ваша карта на сегодня…')
                    ->columnSpanFull(),

                Textarea::make('system_prompt')
                    ->label('Системный промпт для ИИ-расшифровки')
                    ->helperText('Инструкции для GigaChat (роль, стиль, объём ответа). Если пусто — используется встроенный промпт «Матушки Агаты». Вступает в силу для всех новых генераций.')
                    ->placeholder('Ты — Матушка Агата, мудрая таролог. Говори по-русски, тепло и просто…')
                    ->rows(6)
                    ->columnSpanFull(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Сохранить')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        BotSetting::current()->update($data);

        Notification::make()
            ->title('Настройки сохранены')
            ->success()
            ->send();
    }

    public function getView(): string
    {
        return 'filament.pages.manage-bot-settings';
    }

    public function getTitle(): string
    {
        return 'Настройки бота';
    }
}
