<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AgathaStats;
use App\Filament\Widgets\ReadingsChart;
use App\Filament\Widgets\RevenueChart;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    public function getWidgets(): array
    {
        return [
            AgathaStats::make(),
            ReadingsChart::make(),
            RevenueChart::make(),
        ];
    }
}
