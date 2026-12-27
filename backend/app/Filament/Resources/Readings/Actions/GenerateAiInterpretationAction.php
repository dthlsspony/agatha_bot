<?php

namespace App\Filament\Resources\Readings\Actions;

use App\Models\Reading;
use App\Models\ReadingCard;
use App\Services\PythonClient;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Throwable;

/**
 * Генерация ИИ-расшифровки из админки — без оплаты и без списания баланса.
 * Результат сохраняется в readings.explanation_text.
 */
class GenerateAiInterpretationAction
{
    public static function make(): Action
    {
        return Action::make('generateAiInterpretation')
            ->label('Сгенерировать ИИ-расшифровку')
            ->icon('heroicon-o-sparkles')
            ->color('info')
            ->requiresConfirmation()
            ->modalHeading('Генерация ИИ-расшифровки')
            ->modalDescription(
                'Расшифровка будет сгенерирована через GigaChat и сохранена в раскладе. '
                . 'Баланс пользователя не списывается.'
            )
            ->modalSubmitActionLabel('Сгенерировать')
            ->action(function (Reading $record) {
                try {
                    $record->loadMissing('cards.card');

                    $cards = $record->cards->map(fn (ReadingCard $rc) => [
                        'position' => $rc->position,
                        'name_ru' => $rc->card->name_ru,
                        'name_en' => $rc->card->name_en,
                        'reversed' => $rc->reversed,
                        'meaning_short' => $rc->meaning_snapshot,
                        'keywords' => $rc->card->keywords,
                    ])->all();

                    $result = app(PythonClient::class)->explanation($record->question ?? '', $cards);
                    $text = trim((string) ($result['explanation'] ?? ''));

                    if ($text === '') {
                        throw new \RuntimeException('ИИ вернул пустой ответ');
                    }

                    $record->update([
                        'explanation_text' => $text,
                        'explanation_generated_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Расшифровка сгенерирована и сохранена')
                        ->success()
                        ->send();
                } catch (Throwable $e) {
                    Notification::make()
                        ->title('Не удалось сгенерировать расшифровку')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }
}
