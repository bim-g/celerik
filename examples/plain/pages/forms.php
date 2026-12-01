<?php

/**
 * The contact form's page (contact.php): validated in the browser, then again on the server.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Support\Html;

/** @var Caelrik\Ui\Components\Form $form */

return [
    'lead' => 'The browser checks the fields as you type; the server checks them again and shows its errors '
        . 'under them. The phone number has an input mask.',
    'content' => Html::raw(Html::tag('div', ['class' => 'row g-4'], Html::tag(
        'div',
        ['class' => 'col-lg-8 col-xxl-6'],
        (string) Card::make('contact-card')->title('Write to us', 2)->body($form),
    ) . Html::tag(
        'div',
        ['class' => 'col-lg-4'],
        (string) Card::make('contact-help')->title('What happens', 2)->body(Html::raw(
            '<ul class="mb-0 ps-3">'
            . '<li>An e-mail address the server refuses shows its error under the field.</li>'
            . '<li>A message of fewer than 10 characters is refused.</li>'
            . '<li>The CSRF token is checked with <code>hash_equals()</code>.</li>'
            . '<li>When it is sent, a notification says so.</li></ul>',
        )),
    ))),
];
