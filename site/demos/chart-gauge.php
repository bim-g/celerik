<?php

use Caelrik\Ui\Components\Chart;

// ECharts' gauge, loaded again every 2 seconds (refresh()): the dial moves to each new value.
// Here the documentation answers the requests with a value of its own.
return [
    Chart::make('cpu-live')->type('gauge')->title('CPU load', true)->height(300)
        ->labels(['CPU'])
        ->dataset('Load', [42], ['detail' => ['formatter' => '{value}%']])
        ->url('demo-api/chart/cpu')
        ->refresh(2),
];
