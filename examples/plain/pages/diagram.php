<?php

/**
 * The Diagram page: an editable diagram with real endpoints (diagram.php), then the
 * documentation's demos (site/demos/diagram.php).
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Support\Html;

/** @var Caelrik\Ui\Components\Diagram $workflow */
/** @var Closure(string): list<mixed> $pageDemoComponents */

$pageReset = Html::tag(
    'form',
    ['method' => 'post', 'action' => '/workflow/reset', 'class' => 'mt-3'],
    Html::tag('input', ['type' => 'hidden', 'name' => '_token', 'value' => $_SESSION['csrf']])
        . Html::tag('button', ['type' => 'submit', 'class' => 'btn btn-sm btn-outline-secondary'], 'Start again'),
);

$pageHow = '<ul class="small mb-3">'
    . '<li><strong>Add</strong>: the Add a step button. Choose the step it comes after, and the steps it leads to.</li>'
    . '<li><strong>Change and link</strong>: click a step, or its pencil in Steps as text. Check a step under '
    . 'Leads to to draw an arrow to it, uncheck it to remove the arrow, and give the arrow a label.</li>'
    . '<li><strong>Delete</strong>: the Delete button of the same form, after a confirmation.</li>'
    . '</ul>';

$pageCards = Card::make('example-workflow')->addClass('mb-4')
    ->title('An editable diagram', 2)
    ->body(Html::raw($pageHow . $workflow . $pageReset));

$pageDemo = Html::raw(implode('', array_map(Html::content(...), $pageDemoComponents('diagram'))));
$pageCards .= Card::make('example-diagram-demos')->addClass('mb-4')->title('More diagrams', 2)->body($pageDemo);

return [
    'lead' => 'Flowcharts laid out and drawn by PHP. The first one is saved in the session: add, change, link and '
        . 'delete its steps (the code is in examples/plain/diagram.php). The others are the documentation\'s demos.',
    'content' => Html::raw($pageCards),
];
