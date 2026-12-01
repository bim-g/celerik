<?php

/**
 * Chart types: every type of Chart::type(), and the series options most charts need (an area,
 * stacked bars, horizontal bars), each in its card. The chart of people per city is the
 * dashboard's.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Components\Chart;
use Caelrik\Ui\Support\Html;

/** @var array<string, int> $perCity */
/** @var Caelrik\Ui\Components\Chart $chart */

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$quarters = ['Q1', 'Q2', 'Q3', 'Q4'];

// Each card says what its chart is: the chart's own title is for screen readers only.
$charts = [
    'Line' => Chart::make('signups')->type('line')->title('Sign-ups per month', false)->labels($months)
        ->dataset('This year', [12, 15, 14, 19, 23, 21, 26, 24, 28, 31, 30, 37])
        ->dataset('Last year', [8, 9, 12, 11, 14, 16, 15, 18, 17, 20, 22, 24]),

    'Area, smooth' => Chart::make('traffic')->type('line')->title('Visits per month', false)->labels($months)
        ->dataset('Visits', [820, 932, 901, 934, 1290, 1330, 1320, 1410, 1380, 1520, 1610, 1702], [
            'smooth' => true,
            'areaStyle' => ['opacity' => 0.2],
        ]),

    'Bar' => $chart,

    'Stacked bars' => Chart::make('revenue')->type('bar')->title('Revenue per quarter and product', false)
        ->labels($quarters)
        ->dataset('Licences', [120, 132, 101, 134], ['stack' => 'total'])
        ->dataset('Support', [60, 72, 71, 74], ['stack' => 'total'])
        ->dataset('Training', [30, 42, 51, 64], ['stack' => 'total']),

    // The axes swapped in its options: the categories go on the vertical axis.
    'Horizontal bars' => Chart::make('languages')->type('bar')->title('Most used languages', false)
        ->labels($languages = ['PHP', 'JavaScript', 'SQL', 'Python', 'Go'])
        ->dataset('Projects', [42, 38, 30, 12, 6])
        ->options([
            'xAxis' => ['type' => 'value'],
            'yAxis' => ['type' => 'category', 'data' => $languages, 'inverse' => true],
        ]),

    'Pie' => Chart::make('devices')->type('pie')->title('Visits per device', false)
        ->labels(['Desktop', 'Phone', 'Tablet'])
        ->dataset('Visits', [58, 35, 7]),

    'Doughnut' => Chart::make('share')->type('doughnut')->title('People per city', false)
        ->labels(array_keys($perCity))
        ->dataset('People', array_values($perCity)),

    'Polar area' => Chart::make('tickets')->type('polarArea')->title('Tickets per day', false)
        ->labels(['Mon', 'Tue', 'Wed', 'Thu', 'Fri'])
        ->dataset('Tickets', [14, 22, 18, 25, 11]),

    'Radar' => Chart::make('skills')->type('radar')->title('Team skills', false)
        ->labels(['Back end', 'Front end', 'Design', 'Testing', 'Operations'])
        ->dataset('Team A', [9, 6, 4, 7, 8])
        ->dataset('Team B', [5, 9, 8, 6, 4]),

    'Scatter' => Chart::make('orders')->type('scatter')->title('Order value by customer age', false)
        ->dataset('Orders', array_map(
            static fn (int $i): array => ['x' => 18 + ($i * 7) % 50, 'y' => 20 + ($i * 37) % 180],
            range(1, 40),
        )),

    'Bubble' => Chart::make('markets')->type('bubble')->title('Markets: growth, margin and size', false)
        ->dataset('Europe', [['x' => 4, 'y' => 18, 'r' => 12], ['x' => 7, 'y' => 22, 'r' => 8]])
        ->dataset('Africa', [['x' => 12, 'y' => 15, 'r' => 10], ['x' => 9, 'y' => 26, 'r' => 6]])
        ->dataset('Americas', [['x' => 5, 'y' => 30, 'r' => 14], ['x' => 3, 'y' => 12, 'r' => 5]]),
];

$cards = '';
foreach ($charts as $title => $item) {
    $cards .= Html::tag('div', ['class' => 'col-xl-6'], (string) Card::make('card-' . $item->getId())
        ->addClass('h-100')->title($title, 2)->body($item->height(280)));
}

return [
    'lead' => 'Every chart type, drawn by Apache ECharts as SVG, with a data table for screen readers and patterns '
        . 'that tell series apart without color. Charts follow the light and dark mode.',
    'content' => Html::raw(Html::tag('div', ['class' => 'row g-4'], $cards)),
];
