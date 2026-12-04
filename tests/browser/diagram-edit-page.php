<?php

/**
 * An editable diagram, included by server.php: GET /diagram-edit/{flow}?mode=… shows it;
 * POST /diagram-edit/{flow}/steps adds a step, POST /diagram-edit/{flow}/steps/{id} changes or
 * deletes one (_method PATCH or DELETE). Each flow is saved in a file of its own, so tests
 * running side by side do not meet; GET /diagram-edit/{flow}/reset starts it again.
 */

declare(strict_types=1);

use Caelrik\Ui\Assets;
use Caelrik\Ui\Components\Diagram;
use Caelrik\Ui\Data\InvalidStepChange;

$flowName = $flow;
$flowFile = sys_get_temp_dir() . '/caelrik-browser-tests/diagram-' . $flowName . '.json';

$initial = [
    'steps' => [
        'form' => ['text' => 'Fill in the form', 'shape' => 'box', 'color' => null],
        'valid' => ['text' => 'Is it valid?', 'shape' => 'decision', 'color' => null],
        'done' => ['text' => 'Account created', 'shape' => 'terminal', 'color' => 'success'],
    ],
    'arrows' => [['form', 'valid', null], ['valid', 'done', 'Yes'], ['valid', 'form', 'No']],
    'next' => 1,
];
if ($flowAction === '/reset' || !is_file($flowFile)) {
    @mkdir(dirname($flowFile), 0777, true);
    file_put_contents($flowFile, json_encode($initial));
    if ($flowAction === '/reset') {
        http_response_code(204);
        exit;
    }
}
/** @var array{steps: array<string, array{text: string, shape: string, color: ?string}>, arrows: list<array{string, string, ?string}>, next: int} $data */
$data = json_decode((string) file_get_contents($flowFile), true);

$diagram = static function () use (&$data, $flowName): Diagram {
    $diagram = Diagram::make('flow')->label('Sign-up')
        ->createUrl('/diagram-edit/' . $flowName . '/steps')
        ->updateUrl('/diagram-edit/' . $flowName . '/steps/{id}')
        ->deleteUrl('/diagram-edit/' . $flowName . '/steps/{id}')
        ->csrf('t0k3n');
    foreach ($data['steps'] as $id => $step) {
        $diagram->node((string) $id, $step['text'], $step['shape'], $step['color']);
    }
    foreach ($data['arrows'] as [$from, $to, $label]) {
        $diagram->edge($from, $to, $label);
    }

    return $diagram;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['_token'] ?? '') !== 't0k3n') {
        http_response_code(419);
        exit;
    }
    $step = $stepId ?? null;
    $method = $_POST['_method'] ?? 'POST';
    try {
        if ($step === null) {
            $new = $diagram()->newStep($_POST);
            $step = 'step' . $data['next']++;
            $data['steps'][$step] = ['text' => $new->text, 'shape' => $new->shape, 'color' => $new->color];
            if ($new->after !== null) {
                $data['arrows'][] = [$new->after, $step, $new->afterLabel];
            }
            foreach ($new->next as $to => $label) {
                $data['arrows'][] = [$step, $to, $label];
            }
        } elseif ($method === 'DELETE') {
            unset($data['steps'][$step]);
            $data['arrows'] = array_values(array_filter(
                $data['arrows'],
                static fn (array $arrow): bool => $arrow[0] !== $step && $arrow[1] !== $step,
            ));
        } else {
            if ($_POST['text'] === 'Locked') {
                throw new InvalidStepChange('That step is locked.');
            }
            $change = $diagram()->stepChange($_POST, $step);
            $data['steps'][$step] = ['text' => $change->text, 'shape' => $change->shape, 'color' => $change->color];
            $data['arrows'] = array_values(array_filter($data['arrows'], static fn (array $arrow): bool => $arrow[0] !== $step));
            foreach ($change->next as $to => $label) {
                $data['arrows'][] = [$step, (string) $to, $label];
            }
        }
    } catch (InvalidStepChange $error) {
        http_response_code(422);
        header('Content-Type: application/json');
        echo json_encode($error->toArray());
        exit;
    }
    file_put_contents($flowFile, json_encode($data));
    // As an application does, with or without JavaScript: back to the page.
    header('Location: /diagram-edit/' . $flowName, true, 303);
    exit;
}

$mode = ($_GET['mode'] ?? '') === 'dark' ? 'dark' : 'light';
?>
<!doctype html>
<html lang="en" data-bs-theme="<?= $mode ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="data:,">
    <title>Editable diagram (<?= $mode ?>)</title>
    <link rel="stylesheet" href="/vendor/bootstrap/css/bootstrap.min.css">
    <?= Assets::tags('/assets') ?>
</head>
<body>
<main class="container py-3">
    <h1>Editable diagram</h1>
    <?= $diagram() ?>
</main>
</body>
</html>
