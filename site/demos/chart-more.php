<?php

use Caelrik\Ui\Components\Chart;

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
$orders = array_map(static fn (int $day): int => 40 + ($day * 17) % 35 + intdiv($day, 3), range(1, 60));

return [
    // An ECharts theme, and another in dark mode.
    Chart::make('visits-themed')
        ->type('bar')
        ->title('Visits, with the macarons theme')
        ->theme('macarons', 'dark')
        ->labels($months)
        ->dataset('Web', [820, 932, 901, 934, 1290, 1330])
        ->dataset('Shop', [620, 732, 701, 734, 1090, 1130])
        ->height(280),

    // A chart type beyond Chart::type(), from its options: the extras chunk loads for it.
    Chart::make('funnel')
        ->title('Sign-up funnel')
        ->height(280)
        ->options([
            'series' => [[
                'type' => 'funnel',
                'name' => 'Sign-ups',
                'left' => '10%',
                'width' => '80%',
                'top' => 48,
                'bottom' => 8,
                'label' => ['position' => 'inside'],
                'data' => [
                    ['name' => 'Visited', 'value' => 1000],
                    ['name' => 'Signed up', 'value' => 420],
                    ['name' => 'Confirmed', 'value' => 260],
                    ['name' => 'Paid', 'value' => 90],
                ],
            ]],
        ]),

    // Zooming and an average line on a long series.
    Chart::make('daily')
        ->type('line')
        ->title('Daily orders')
        ->labels(array_map(static fn (int $day): string => "Day $day", range(1, 60)))
        ->dataset('Orders', $orders, [
            'smooth' => true,
            'areaStyle' => ['opacity' => 0.12],
            'markLine' => ['data' => [['type' => 'average', 'name' => 'Average']]],
        ])
        ->options(['dataZoom' => [['type' => 'inside'], ['type' => 'slider']], 'grid' => ['right' => 48]])
        ->height(300),
];
