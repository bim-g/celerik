<?php

/**
 * The contact form, included by index.php after session_start().
 *
 *   POST /contact   validates the form: errors are shown under the fields, the CSRF token is
 *                   checked with hash_equals(), and a sent message becomes a notification.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Form;
use Caelrik\Ui\Components\Form\Field;

/** @var string $path */

$errors = [];
$message = null;

if ($path === '/contact' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['_token'] ?? ''))) {
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
    if (filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Please enter a valid e-mail address.';
    }
    if (mb_strlen(trim((string) ($_POST['message'] ?? ''))) < 10) {
        $errors['message'] = 'The message must be at least 10 characters.';
    }
    $message = $errors === [] ? 'Thanks, your message was sent.' : null;
}

$form = Form::make('contact')
    ->action('/contact')
    ->csrf($_SESSION['csrf'])
    ->add(
        Field::text('name')->required()->maxLength(80),
        Field::email('email')->required(),
        Field::tel('phone')->mask('(999) 999-9999')->help('Optional.'),
        Field::textarea('message')->required()->minLength(10),
    )
    ->errors($errors)
    // Only re-fill this form when it is the one that was posted.
    ->values($path === '/contact' && $message === null ? $_POST : [])
    ->submit('Send');
