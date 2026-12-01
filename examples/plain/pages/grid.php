<?php

/**
 * The Grid page: 250 people, paged, sorted and searched by the server (/people.json).
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Support\Html;

/** @var Caelrik\Ui\Components\Grid $grid */

return [
    'lead' => 'The grid asks /people.json for each page: the server pages, sorts and searches 250 people, '
        . 'on the declared columns only. Export copies, saves or prints the rows.',
    'content' => Card::make('grid-card')->body($grid)->footer(Html::raw(
        'Try <code>/people.json?page=2&amp;per_page=5&amp;sort=-name&amp;search=paris</code>: '
        . 'the endpoint also takes this simple format.',
    )),
];
