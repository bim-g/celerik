<?php

/**
 * The Theme builder page (theme-builder.php): previews this example's form, grid, tabs and
 * chart, and saves the theme in the session. The user menu switches to it.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\ThemeBuilder;
use Caelrik\Ui\Theme\Theme;

/** @var Caelrik\Ui\Theme\Theme|null $savedTheme */
/** @var Caelrik\Ui\Components\Form $form */
/** @var Caelrik\Ui\Components\Grid $grid */
/** @var Caelrik\Ui\Components\Tabs $tabs */
/** @var Caelrik\Ui\Components\Chart $chart */

return [
    'lead' => 'Choose colors, radius and fonts: the preview follows. Save keeps the theme for this session, and the '
        . 'user menu switches the example to it.',
    'content' => ThemeBuilder::make('builder')
        ->theme($savedTheme ?? Theme::preset('bootstrap'))
        ->saveUrl('/theme-builder/save')
        ->csrf($_SESSION['csrf'])
        ->preview($form, $grid, $tabs, $chart),
];
