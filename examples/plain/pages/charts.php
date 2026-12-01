<?php

/**
 * The Charts page: a bar, a line and a doughnut chart, from the example's people.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Components\Chart;
use Caelrik\Ui\Support\Html;

/** @var array<string, int> $perCity */
/** @var Caelrik\Ui\Components\Chart $chart */

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

$signups = Chart::make('signups')
    ->type('line')
    ->title('Sign-ups per month', visible: false)
    ->labels($months)
    ->dataset('This year', [12, 15, 14, 19, 23, 21, 26, 24, 28, 31, 30, 37])
    ->dataset('Last year', [8, 9, 12, 11, 14, 16, 15, 18, 17, 20, 22, 24])
    ->height(300);

$share = Chart::make('share')
    ->type('doughnut')
    ->title('Share per city', visible: false)
    ->labels(array_keys($perCity))
    ->dataset('People', array_values($perCity))
    ->height(300);

$card = static fn (string $id, string $title, Chart $chart): string => Html::tag(
    'div',
    ['class' => 'col-xl-6'],
    (string) Card::make($id)->addClass('h-100')->title($title, 2)->body($chart),
);

return [
    'lead' => 'Charts are drawn by Apache ECharts, as SVG, with a data table for screen readers. '
        . 'They follow the light and dark mode.',
    'content' => Html::raw(Html::tag(
        'div',
        ['class' => 'row g-4'],
        $card('signups-card', 'Sign-ups', $signups)
            . $card('share-card', 'Share per city', $share)
            . Html::tag('div', ['class' => 'col-12'], (string) Card::make('cities-card')
                ->title('People per city', 2)
                ->body($chart)),
    )),
];
