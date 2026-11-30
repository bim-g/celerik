<?php

/**
 * Charts on Apache ECharts, included by server.php (GET /charts?mode=…; the remote chart
 * reads GET /charts/signups). The page has a strict Content Security Policy.
 */

declare(strict_types=1);

use Caelrik\Ui\Assets;
use Caelrik\Ui\Components\Chart;

$mode = ($_GET['mode'] ?? '') === 'dark' ? 'dark' : 'light';
$months = ['Jan', 'Feb', 'Mar', 'Apr'];
?>
<!doctype html>
<html lang="en" data-bs-theme="<?= $mode ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Security-Policy"
          content="default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; connect-src 'self'">
    <link rel="icon" href="data:,">
    <title>Charts (<?= $mode ?>)</title>
    <link rel="stylesheet" href="/vendor/bootstrap/css/bootstrap.min.css">
    <?= Assets::tags('/assets') ?>
</head>
<body>
<main class="container py-3">
    <h1>Charts</h1>
    <div class="row g-4">
        <div class="col-lg-6">
            <?= Chart::make('lines')->type('line')->title('Revenue by region')->labels($months)
                ->dataset('North', [12, 19, 15, 21])->dataset('South', [9, 11, 17, 16])->dataset('East', [6, 8, 10, 14]) ?>
        </div>
        <div class="col-lg-6">
            <?= Chart::make('bars')->type('bar')->title('Orders')->labels($months)->patterns()
                ->dataset('Web', [5, 7, 6, 9])->dataset('Shop', [3, 4, 5, 4]) ?>
        </div>
        <div class="col-lg-4">
            <?= Chart::make('share')->type('doughnut')->title('Share by channel')->labels(['Web', 'Shop', 'Phone'])
                ->dataset('2026', [55, 30, 15]) ?>
        </div>
        <div class="col-lg-4">
            <?= Chart::make('vintage')->type('bar')->title('With an ECharts theme')->theme('vintage', 'dark')
                ->labels($months)->dataset('Visits', [120, 200, 150, 80]) ?>
        </div>
        <div class="col-lg-4">
            <?= Chart::make('signups')->type('line')->title('Sign-ups')->url('/charts/signups') ?>
        </div>
        <div class="col-lg-6">
            <?= Chart::make('zoom')->type('line')->title('Daily visits')->height(280)
                ->labels(array_map(static fn (int $day): string => "Day $day", range(1, 30)))
                ->dataset('Visits', array_map(static fn (int $day): int => 100 + ($day * 37) % 90, range(1, 30)), [
                    'markLine' => ['data' => [['type' => 'average', 'name' => 'Average']]],
                ])
                ->options(['dataZoom' => [['type' => 'inside'], ['type' => 'slider']]]) ?>
        </div>
        <div class="col-lg-6">
            <?= Chart::make('heatmap')->title('Busy hours')->height(280)->options([
                'xAxis' => ['type' => 'category', 'data' => ['Mon', 'Tue', 'Wed']],
                'yAxis' => ['type' => 'category', 'data' => ['9h', '12h', '15h']],
                'visualMap' => ['min' => 0, 'max' => 10, 'calculable' => true, 'orient' => 'horizontal', 'left' => 'center', 'bottom' => 0],
                'grid' => ['bottom' => 64],
                'series' => [['type' => 'heatmap', 'name' => 'Visits', 'data' => [[0, 0, 5], [1, 1, 9], [2, 2, 2], [0, 2, 7]]]],
            ]) ?>
        </div>
    </div>
</main>
</body>
</html>
