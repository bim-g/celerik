<?php

use Caelrik\Ui\Components\Notification;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;

// The page's notifications, shown at the top right. After a redirect, fill it from the session
// (Notification::make('flash')->fromFlash($flash)); here it starts empty, and each button shows
// a notification from JavaScript, as after an AJAX request: Caelrik.notify(type, message).
$notification = Notification::make('flash')->position('right', 'top');

$kinds = [
    'success' => ['Success', 'check-circle', 'Profile saved.'],
    'info' => ['Information', 'info-circle', 'A new version is available.'],
    'warning' => ['Warning', 'exclamation-triangle', 'Your session ends in 5 minutes.'],
    'error' => ['Error', 'x-octagon', 'The export failed. Errors stay until dismissed.'],
];
$buttons = '';
foreach ($kinds as $type => [$label, $icon, $message]) {
    $buttons .= Html::tag('button', [
        'type' => 'button',
        'class' => 'btn btn-' . ($type === 'error' ? 'danger' : $type),
        'data-notify' => $type,
        'data-message' => $message,
    ], Icon::beside(Icon::make($icon), Html::escape($label)));
}

return [
    $notification,
    Html::raw(Html::tag('div', ['class' => 'd-flex flex-wrap gap-2'], $buttons)
        . '<script>document.addEventListener(\'click\', function (event) {'
        . ' var button = event.target.closest(\'[data-notify]\');'
        . ' if (button) { Caelrik.notify(button.dataset.notify, button.dataset.message); }'
        . ' });</script>'),
];
