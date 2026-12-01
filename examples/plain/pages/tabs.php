<?php

/**
 * Tabs: the documentation's demo, and tabs with icons that remember the selected one in the
 * address (ui.php).
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Support\Html;

/** @var Caelrik\Ui\Components\Tabs $tabs */
/** @var Closure(string): list<mixed> $pageDemoComponents */

return [
    'lead' => 'Tabs moved through with the arrow keys, Home and End, with text or HTML in each panel.',
    'content' => Html::raw(Html::tag('div', ['class' => 'row g-4'], Html::tag(
        'div',
        ['class' => 'col-lg-6'],
        (string) Card::make('tabs-plain')->addClass('h-100')->title('Account settings', 2)
            ->body($pageDemoComponents('tabs')[0]),
    ) . Html::tag(
        'div',
        ['class' => 'col-lg-6'],
        (string) Card::make('tabs-card')->addClass('h-100')->title('With icons, remembered in the address', 2)
            ->body(Html::raw('<p>Choose a tab, then reload the page: the address keeps it (<code>#forms</code>).</p>'
                . $tabs)),
    ))),
];
