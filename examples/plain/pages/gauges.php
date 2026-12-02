<?php

/**
 * Gauges and sparklines, as on a monitoring screen: a live gauge per server figure with its
 * bands (loaded again every few seconds from /gauges/{figure}.json, in index.php), the
 * quarter's goals as bars with a target, and a table of weekly figures with a small chart
 * beside each number. All drawn by ECharts.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Components\Gauge;
use Caelrik\Ui\Components\Sparkline;
use Caelrik\Ui\Support\Html;

// Server load: green, then orange, then red.
$load = static fn (Gauge $gauge): Gauge => $gauge
    ->format('{value}%')
    ->band(0, 60, 'success', 'Normal')
    ->band(60, 85, 'warning', 'High')
    ->band(85, 100, 'danger', 'Critical');

$servers = [
    'CPU' => [$load(Gauge::make('gauge-cpu')->label('CPU')->value(72)->target(90)), 'Alert above 90%', 'cpu'],
    'Memory' => [$load(Gauge::make('gauge-memory')->label('Memory')->value(41)), 'Of 16 GB', 'memory'],
    'Disk' => [$load(Gauge::make('gauge-disk')->label('Disk')->value(93)), 'Clean up the logs', 'disk'],
    'Response time' => [
        Gauge::make('gauge-latency')->label('Response time')->value(180)->range(0, 500)->format('{value} ms')
            ->color('info'),
        'Average of the last minute',
        'latency',
    ],
];
$serverCards = '';
foreach ($servers as $name => [$gauge, $note, $figure]) {
    // Live: the gauge loads its figure again every 3 seconds.
    $gauge->url('/gauges/' . $figure . '.json')->refresh(3);
    $serverCards .= Html::tag('div', ['class' => 'col-sm-6 col-xl-3'], (string) Card::make('card-' . $gauge->getId())
        ->addClass('h-100 text-center')
        ->body(Html::raw(Html::tag('div', ['class' => 'd-flex justify-content-center'], (string) $gauge)
            . Html::tag('p', ['class' => 'small text-body-secondary mb-0 mt-2'], Html::escape($note)))));
}

$goals = Gauge::make('goal-sales')->label('Sales vs goal')->value(84000)->range(0, 120000)->format('${value}')
        ->linear()->target(100000)
    . Gauge::make('goal-storage')->label('Storage used')->value(1250)->range(0, 2000)->format('{value} GB')
        ->linear()->band(0, 1500, 'success', 'OK')->band(1500, 2000, 'danger', 'Almost full')->target(1500)
    . Gauge::make('goal-tickets')->label('Tickets closed')->value(312)->range(0, 400)->linear()->color('success')
        ->target(350);

// Each figure: its sparkline, the last value and the change since the week before.
$figures = [
    ['Revenue', [8, 9, 12, 11, 14, 13, 16], 'area', 'primary', 'k$'],
    ['Profit', [3, -2, 0, 5, 4, -1, 6], 'bar', 'success', 'k$'],
    ['Visitors', [1.2, 1.4, 1.3, 1.8, 2.1, 1.9, 2.4], 'line', 'info', 'k'],
    ['Errors', [5, 4, 6, 3, 2, 2, 1], 'line', 'danger', ''],
];
$rows = '';
foreach ($figures as [$label, $values, $type, $color, $unit]) {
    $last = $values[count($values) - 1];
    $change = $last - $values[count($values) - 2];
    $rows .= Html::tag(
        'tr',
        [],
        Html::tag('th', ['scope' => 'row'], Html::escape($label))
        . Html::tag('td', [], (string) Sparkline::make()->label($label)->values($values)->type($type)
            ->color($color)->markLast($type !== 'bar'))
        . Html::tag('td', ['class' => 'text-end fw-semibold'], Html::escape($last . $unit))
        . Html::tag('td', ['class' => 'text-end text-body-secondary'], Html::escape(sprintf('%+g', $change))),
    );
}
$table = Html::tag('table', ['class' => 'table align-middle mb-0'], Html::tag(
    'thead',
    [],
    '<tr><th scope="col">Figure</th><th scope="col">Last 7 weeks</th><th scope="col" class="text-end">Now</th>'
        . '<th scope="col" class="text-end">Change</th></tr>',
) . Html::tag('tbody', [], $rows));

return [
    'lead' => 'Dials and bars for a value in a range, with colored bands and a target, and small charts beside '
        . 'a number, drawn by ECharts. The server gauges are live: they load their figure every 3 seconds.',
    'content' => Html::raw(
        Html::tag('h2', ['class' => 'example-section-title mt-0'], 'Servers')
        . Html::tag('div', ['class' => 'row g-4'], $serverCards)
        . Html::tag('div', ['class' => 'row g-4 mt-0'], Html::tag(
            'div',
            ['class' => 'col-lg-6'],
            (string) Card::make('card-goals')->addClass('h-100')->title('Goals this quarter', 2)
                ->body(Html::raw(Html::tag('div', ['class' => 'd-grid gap-3'], $goals))),
        ) . Html::tag(
            'div',
            ['class' => 'col-lg-6'],
            (string) Card::make('card-figures')->addClass('h-100')->title('Weekly figures', 2)
                ->body(Html::raw($table)),
        )),
    ),
];
