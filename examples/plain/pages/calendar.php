<?php

/**
 * The Calendar page: the Scheduler, with its events kept in the session (calendar.php).
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;

/** @var Caelrik\Ui\Components\Scheduler $scheduler */

return [
    'lead' => 'Drag or resize an event to move it, select a time range to create one, click an event to delete it. '
        . 'Each change is sent to an endpoint with the CSRF token, and kept in the session.',
    'content' => Card::make('calendar-card')->body($scheduler),
];
