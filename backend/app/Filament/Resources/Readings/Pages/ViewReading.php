<?php

namespace App\Filament\Resources\Readings\Pages;

use App\Filament\Resources\Readings\Actions\GenerateAiInterpretationAction;
use App\Filament\Resources\Readings\ReadingResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewReading extends ViewRecord
{
    protected static string $resource = ReadingResource::class;

    protected function getHeaderActions(): array
    {
        return [
            GenerateAiInterpretationAction::make(),
            EditAction::make(),
        ];
    }
}
