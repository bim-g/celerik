<?php

/**
 * Modal: the kinds of dialog of the documentation's demo (a form, a confirmation, long
 * content, full screen), and the newsletter form of ui.php, checked by the server.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Support\Html;

/** @var Caelrik\Ui\Components\Modal $newsletterModal */
/** @var Closure(string): list<mixed> $pageDemoComponents */

$kinds = '';
foreach ($pageDemoComponents('modal') as $item) {
    $kinds .= Html::content($item);
}

return [
    'lead' => 'A dialog that keeps focus inside, closes with Escape and returns focus to its button. '
        . 'Each button opens a kind of dialog.',
    'content' => Html::raw(Html::tag('div', ['class' => 'row g-4'], Html::tag(
        'div',
        ['class' => 'col-lg-7'],
        (string) Card::make('modal-kinds')->addClass('h-100')->title('Kinds of dialog', 2)->body(Html::raw(
            '<p>A form, a small confirmation in the middle of the window, long content that scrolls, '
            . 'and the whole window.</p>' . $kinds,
        )),
    ) . Html::tag(
        'div',
        ['class' => 'col-lg-5'],
        (string) Card::make('modal-card')->addClass('h-100')->title('A form checked by the server', 2)
            ->body(Html::raw(
                '<p>Try an address without "@": the page comes back with the modal open and the error in it. '
                . 'A good address closes it, and a notification confirms after the redirect.</p>'
                . $newsletterModal->trigger('Subscribe to the newsletter'),
            )),
    )) . $newsletterModal),
];
