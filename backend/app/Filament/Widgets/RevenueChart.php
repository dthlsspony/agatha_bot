<?php

namespace App\Filament\Widgets;

use App\Models\Payment;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

class RevenueChart extends ChartWidget
{
    protected ?string $heading = 'Выручка по дням (★, 30 дней)';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $from = today()->subDays(29);

        $rows = Payment::query()
            ->select(DB::raw('DATE(paid_at) as day'), DB::raw('sum(amount) as total'))
            ->where('status', Payment::STATUS_PAID)
            ->where('paid_at', '>=', $from)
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
                    'label' => '★',
                    'data' => $data,
                    'backgroundColor' => '#f59e0b',
                    'borderColor' => '#f59e0b',
                    'fill' => true,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
