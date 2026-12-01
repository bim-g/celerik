<?php

/**
 * The dashboard: Stats with sparklines, the chart of people per city, this week's events from
 * the calendar, and a card for each page of the example.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Components\Stat;
use Caelrik\Ui\Components\Stats;
use Caelrik\Ui\Data\Event;
use Caelrik\Ui\Support\Html;
use Caelrik\Ui\Support\Icon;

/** @var list<array<string, mixed>> $people */
/** @var array<string, int> $perCity */
/** @var Caelrik\Ui\Components\Chart $chart */
/** @var string $filesRoot */
/** @var array<string, array{string, string, string, ?string}> $pages */

$events = array_map(static fn (array $event): Event => Event::fromArray($event), array_values($_SESSION['events']));
usort($events, static fn (Event $a, Event $b): int => $a->start <=> $b->start);
$files = iterator_count(new FilesystemIterator($filesRoot, FilesystemIterator::SKIP_DOTS));

$stats = Stats::make('overview')->label('Overview')->columns(4)->add(
    Stat::make('stat-people')->label('People')->value(count($people))->icon('people')
        ->trend(12.5, 'since last month')->sparkline([180, 192, 201, 214, 222, 238, 250])->link('/grid'),
    Stat::make('stat-cities')->label('Cities')->value(count($perCity))->icon('geo-alt')->color('info')
        ->description(implode(', ', array_keys($perCity))),
    Stat::make('stat-events')->label('Events')->value(count($events))->icon('calendar-event')->color('success')
        ->description('In the team calendar')->link('/calendar'),
    Stat::make('stat-files')->label('Files')->value($files)->icon('folder2')->color('warning')
        ->description('In the shared folder')->link('/files'),
);

$agenda = '';
foreach ($events as $event) {
    $when = $event->allDay ? $event->start->format('l j F') : $event->start->format('l j F, H:i');
    $agenda .= Html::tag('li', ['class' => 'example-agenda-item'], Icon::make('calendar-event')
        . Html::tag('span', [], Html::tag('strong', [], Html::escape($event->title))
            . Html::tag('span', ['class' => 'd-block small text-body-secondary'], Html::escape($when))));
}
$agenda = $agenda === ''
    ? Html::tag('p', ['class' => 'text-body-secondary mb-0'], 'Nothing planned: add an event in the calendar.')
    : Html::tag('ul', ['class' => 'list-unstyled mb-0 example-agenda'], $agenda);

// A card for each group of the menu (pages.php), with a link to each of its pages.
$descriptions = [
    'Data' => 'Records in tables, lists and trees.',
    'Charts' => 'Numbers and structures, drawn.',
    'Planning' => 'Time, and work moving forward.',
    'Forms' => 'Every kind of field, and the forms around them.',
    'Editors' => 'Rich content, written and uploaded.',
    'Documents' => 'Files, PDFs, media and codes.',
    'Layout' => 'How a page is arranged and moved through.',
    'Feedback' => 'What the page tells you.',
];
$tiles = '';
foreach ($descriptions as $group => $description) {
    $links = '';
    foreach ($pages as $url => $entry) {
        if ($entry['group'] === $group) {
            $links .= Html::tag('li', [], Html::tag('a', ['href' => $url], Html::escape($entry['title'])));
        }
    }
    $tiles .= Html::tag('div', ['class' => 'col'], (string) Card::make('tile-' . strtolower($group))
        ->addClass('h-100 example-tile')
        ->title($group, 3)
        ->body(Html::raw(
            Html::tag('span', ['class' => 'example-tile-icon'], (string) Icon::make(GROUP_ICONS[$group]))
            . Html::tag('p', ['class' => 'card-text'], Html::escape($description))
            . Html::tag('ul', ['class' => 'example-tile-links list-unstyled mb-0'], $links),
        )));
}

return [
    'lead' => 'An admin application made only of Caelrik UI components, with plain PHP: open a page in the menu.',
    'content' => Html::raw(
        $stats
        . Html::tag('div', ['class' => 'row g-4 mt-0'], Html::tag(
            'div',
            ['class' => 'col-xl-8'],
            (string) Card::make('chart-card')->addClass('h-100')->title('People per city', 2)->body($chart),
        ) . Html::tag(
            'div',
            ['class' => 'col-xl-4'],
            (string) Card::make('agenda-card')->addClass('h-100')->title('Agenda', 2)->body(Html::raw($agenda))
                ->footer(Html::raw('<a href="/calendar">Open the calendar</a>')),
        ))
        . Html::tag('h2', ['class' => 'example-section-title'], 'Explore the components')
        . Html::tag('div', ['class' => 'row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3'], $tiles),
    ),
];
