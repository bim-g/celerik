<?php

use Caelrik\Ui\Components\Form;
use Caelrik\Ui\Components\Form\Field;
use Caelrik\Ui\Components\Modal;
use Caelrik\Ui\Support\Html;

// A form: the footer's button submits the form in the body. A click outside does not close
// it, so what was typed is not lost.
$contact = Modal::make('contact')
    ->title('Contact us')
    ->body(Form::make('contact-form')->add(Field::email('email', 'E-mail')->required())->submit(null))
    ->cancelButton()
    ->button('Send', 'primary', attributes: ['type' => 'submit', 'form' => 'contact-form'])
    ->staticBackdrop();

// A confirmation: small, in the middle of the window.
$confirm = Modal::make('confirm-delete')
    ->title('Delete this file?')
    ->body('"Annual report.pdf" will be deleted. This cannot be undone.')
    ->size('sm')
    ->centered()
    ->cancelButton('Keep it')
    ->button('Delete', 'danger', dismiss: true);

// Long content: the body scrolls, the title and the buttons stay in view.
$terms = Modal::make('terms')
    ->title('Terms of use')
    ->body(Html::raw(str_repeat(
        '<p>You keep the rights to what you upload. We keep it safe, and we delete it when you ask.</p>',
        24,
    )))
    ->size('lg')
    ->scrollable()
    ->cancelButton('Decline')
    ->button('Accept', dismiss: true);

// The whole window, for a preview.
$preview = Modal::make('preview')
    ->title('Preview')
    ->body('The dialog takes the whole window: for a preview, or a long form on a small screen.')
    ->size('fullscreen')
    ->cancelButton('Close');

return [
    Html::raw('<div class="d-flex flex-wrap gap-2">'
        . $contact->trigger('A form')
        . $confirm->trigger('A confirmation', 'danger')
        . $terms->trigger('Long content', 'secondary')
        . $preview->trigger('Full screen', 'secondary')
        . '</div>'),
    $contact,
    $confirm,
    $terms,
    $preview,
];
