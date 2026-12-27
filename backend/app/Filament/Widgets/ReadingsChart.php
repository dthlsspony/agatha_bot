<?php

namespace App\Filament\Widgets;

use App\Models\Reading;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class ReadingsChart extends ChartWidget
{
    protected ?string $heading = 'Расклады по дням (30 дней)';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $from = today()->subDays(29);

        $rows = Reading::query()
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('count(*) as total'))
            ->where('created_at', '>=', $from)
            ->groupBy('day')
            ->pluck('total', 'day');

        $labels = [];
        $data = [];
        for ($i = 0; $i < 30; $i++) {
            $day = today()->subDays(29 - $i);
            $labels[] = $day->format('d.m');
            $data[] = (int) ($rows[$day->toDateString()] ?? 0);
        }

        return [
            'datasets' => [
                [
                    'label' => 'Расклады',
                    'data' => $data,
                    'backgroundColor' => '#d4a24c',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
