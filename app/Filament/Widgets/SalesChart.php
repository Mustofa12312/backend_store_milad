<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\Order;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SalesChart extends ChartWidget
{
    protected ?string $heading = 'Grafik Penjualan 14 Hari Terakhir';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $labels = [];
        $revenues = [];

        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::now(config('app.display_timezone', 'Asia/Jakarta'))->subDays($i);
            $labels[] = $date->format('d M');

            $startUtc = $date->copy()->startOfDay()->utc();
            $endUtc = $date->copy()->endOfDay()->utc();

            $revenues[] = (float) Order::query()
                ->where('payment_status', PaymentStatus::PAID)
                ->whereBetween('created_at', [$startUtc, $endUtc])
                ->sum('grand_total');
        }

        return [
            'datasets' => [
                [
                    'label' => 'Omzet Lunas (Rp)',
                    'data' => $revenues,
                    'borderColor' => '#123B2A',
                    'backgroundColor' => 'rgba(18, 59, 42, 0.14)',
                    'fill' => true,
                    'tension' => 0.35,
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
