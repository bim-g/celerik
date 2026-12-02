<?php

/**
 * Live charts, included by server.php (GET /live-chart?mode=…): a gauge that loads its value
 * again every second (GET /live-chart/cpu answers a value that changes at each call), and one
 * the test gives new data with Caelrik.updateChart().
 */

declare(strict_types=1);

use Caelrik\Ui\Assets;
use Caelrik\Ui\Components\Chart;

$mode = ($_GET['mode'] ?? '') === 'dark' ? 'dark' : 'light';
?>
<!doctype html>
<html lang="en" data-bs-theme="<?= $mode ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="data:,">
    <title>Live charts (<?= $mode ?>)</title>
    <link rel="stylesheet" href="/vendor/bootstrap/css/bootstrap.min.css">
    <?= Assets::tags('/assets') ?>
</head>
<body>
<main class="container py-3">
    <h1>Live charts</h1>
    <div class="row">
        <div class="col-6">
            <?= Chart::make('cpu')->type('gauge')->title('CPU load', true)->height(300)
                ->labels(['CPU'])->dataset('Load', [10], ['detail' => ['formatter' => '{value}%']])
                ->url('/live-chart/cpu')->refresh(1) ?>
        </div>
        <div class="col-6">
            <?= Chart::make('latency')->type('gauge')->title('Response time', true)->height(300)
                ->labels(['API'])->dataset('Latency', [120], ['max' => 500, 'detail' => ['formatter' => '{value} ms']]) ?>
        </div>
    </div>
</main>
</body>
</html>
