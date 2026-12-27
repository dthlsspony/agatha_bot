<?php

namespace App\Filament\Resources\Readings;

use App\Filament\Resources\Readings\Pages\EditReading;
use App\Filament\Resources\Readings\Pages\ListReadings;
use App\Filament\Resources\Readings\Pages\ViewReading;
use App\Filament\Resources\Readings\RelationManagers\CardsRelationManager;
use App\Filament\Resources\Readings\Schemas\ReadingForm;
use App\Filament\Resources\Readings\Tables\ReadingsTable;
use App\Models\Reading;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ReadingResource extends Resource
{
    protected static ?string $model = Reading::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?string $navigationLabel = 'Расклады';

    protected static ?string $modelLabel = 'расклад';

    protected static ?string $pluralModelLabel = 'расклады';

    public static function canCreate(): bool
    {
        return false; // расклады создаются только через миниапп
    }

    public static function form(Schema $schema): Schema
    {
        return ReadingForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReadingsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            CardsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReadings::route('/'),
            'view' => ViewReading::route('/{record}'),
            'edit' => EditReading::route('/{record}/edit'),
        ];
    }
}
