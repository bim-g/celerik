<?php

/**
 * Tabs, a modal with a form, and notifications (ui.php).
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Support\Html;

/** @var Caelrik\Ui\Components\Tabs $tabs */
/** @var Caelrik\Ui\Components\Modal $newsletterModal */

return [
    'lead' => 'The tabs remember the selected one in the address. The newsletter form opens in a modal: '
        . 'a refused address reopens it, a subscription shows a notification after the redirect.',
    'content' => Html::raw(Html::tag('div', ['class' => 'row g-4'], Html::tag(
        'div',
        ['class' => 'col-lg-7'],
        (string) Card::make('tabs-card')->addClass('h-100')->title('Tabs', 2)->body($tabs),
    ) . Html::tag(
        'div',
        ['class' => 'col-lg-5'],
        (string) Card::make('modal-card')->addClass('h-100')->title('Modal and notifications', 2)->body(Html::raw(
            '<p>The form inside checks its e-mail address on the server.</p>'
            . $newsletterModal->trigger('Subscribe to the newsletter'),
        )),
    )) . $newsletterModal),
];
