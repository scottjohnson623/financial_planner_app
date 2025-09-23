<?php

declare(strict_types=1);

namespace App\Filament\Resources\Transactions\Widgets;

use App\Models\Transaction;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

final class TransactionsCountChart extends ChartWidget
{
    protected ?string $heading = 'Transactions Count Chart';

    protected function getData(): array
    {
        $data = Transaction::query()
            ->selectRaw('DATE(transaction_time) as date, COUNT(*) as count')
            ->where('transaction_time', '>', now()->subDays(30))
            ->groupBy(DB::raw('DATE(transaction_time)'))
            ->orderBy('date')
            ->pluck('count', 'date')
            ->toArray();

        return [
            'datasets' => [
                [
                    'label' => 'Transactions by day',
                    'data' => array_values($data),
                ],
            ],
            'labels' => array_keys($data),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
