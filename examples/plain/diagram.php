<?php

/**
 * The editable Diagram, included by index.php after session_start(). Its steps are kept in the
 * session as rows, as a database table would hold them: id, text, shape, color, and next, the
 * steps each one leads to with their arrows' labels ([3 => 'Yes', 4 => 'No']). Endpoints:
 *
 *   POST /workflow/steps          a new step (Diagram::newStep())
 *   POST /workflow/steps/{id}     _method PATCH: a changed step (Diagram::stepChange())
 *                                 _method DELETE: the step and its arrows are deleted
 *   POST /workflow/reset          the sample steps again
 *
 * Each one checks the CSRF token, saves, then redirects back to /diagram (303): the page draws
 * the diagram again, and the diagram's script puts it in place. A refused change answers 422
 * with its message to the script, and a flash message to a page sent without JavaScript.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Diagram;
use Caelrik\Ui\Data\InvalidStepChange;

/** @var string $path */

const WORKFLOW_SAMPLE = [
    1 => ['text' => 'Submit a leave request', 'shape' => 'terminal', 'color' => null, 'next' => [2 => null]],
    2 => [
        'text' => 'Does the manager approve?', 'shape' => 'decision', 'color' => null,
        'next' => [3 => 'Yes', 4 => 'No'],
    ],
    3 => ['text' => 'Leave approved', 'shape' => 'terminal', 'color' => 'success', 'next' => []],
    4 => ['text' => 'Change the dates', 'shape' => 'box', 'color' => 'warning', 'next' => [2 => null]],
];

if (!isset($_SESSION['workflow'])) {
    $_SESSION['workflow'] = WORKFLOW_SAMPLE;
    $_SESSION['workflow_next_id'] = 5;
}

// The diagram, from the saved rows. Built before a change is read, so that the change is
// checked against these steps.
$workflowDiagram = static function (): Diagram {
    $rows = [];
    foreach ($_SESSION['workflow'] as $id => $step) {
        $rows[] = ['id' => $id] + $step;
    }

    return Diagram::make('workflow')
        ->label('Leave request')
        ->fromRows($rows)
        ->createUrl('/workflow/steps')
        ->updateUrl('/workflow/steps/{id}')
        ->deleteUrl('/workflow/steps/{id}')
        ->csrf($_SESSION['csrf']);
};

if (preg_match('~^/workflow/(steps(?:/(\d+))?|reset)$~', $path, $workflowRoute) === 1) {
    $workflowToken = (string) ($_POST['_token'] ?? '');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !hash_equals($_SESSION['csrf'], $workflowToken)) {
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
    $stepId = isset($workflowRoute[2]) ? (int) $workflowRoute[2] : null;
    $method = strtoupper((string) ($_POST['_method'] ?? 'POST'));

    try {
        if ($workflowRoute[1] === 'reset') {
            $_SESSION['workflow'] = WORKFLOW_SAMPLE;
            $_SESSION['workflow_next_id'] = 5;
        } elseif ($stepId === null) {
            // Add: the new step, the arrow from the step it comes after, and its own arrows.
            $new = $workflowDiagram()->newStep($_POST);
            $id = $_SESSION['workflow_next_id']++;
            $_SESSION['workflow'][$id] = [
                'text' => $new->text, 'shape' => $new->shape, 'color' => $new->color, 'next' => $new->next,
            ];
            if ($new->after !== null) {
                $_SESSION['workflow'][(int) $new->after]['next'][$id] = $new->afterLabel;
            }
        } elseif (!isset($_SESSION['workflow'][$stepId])) {
            http_response_code(404);
            exit('Unknown step.');
        } elseif ($method === 'DELETE') {
            // Delete: the step, and every arrow that leads to it.
            unset($_SESSION['workflow'][$stepId]);
            foreach ($_SESSION['workflow'] as &$step) {
                unset($step['next'][$stepId]);
            }
            unset($step);
        } else {
            // Change: its text, shape and color, and the steps it leads to (all of them: an
            // unchecked step is no longer in the list).
            $change = $workflowDiagram()->stepChange($_POST, (string) $stepId);
            $_SESSION['workflow'][$stepId] = [
                'text' => $change->text, 'shape' => $change->shape, 'color' => $change->color, 'next' => $change->next,
            ];
        }
    } catch (InvalidStepChange $error) {
        // The diagram's script sends X-Requested-With: its form stays open and says why.
        if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest') {
            http_response_code(422);
            header('Content-Type: application/json');
            echo json_encode($error->toArray());
            exit;
        }
        $_SESSION['flash']['danger'][] = $error->getMessage();
    }

    header('Location: /diagram', true, 303);
    exit;
}

$workflow = $workflowDiagram();
