<?php

/**
 * Theme builder, included by index.php after session_start().
 *
 *   GET  /theme-builder          the ThemeBuilder page (pages/theme-builder.php), previewing
 *                                this example's form, grid, tabs and chart
 *   POST /theme-builder/save     saves the theme in the session (JSON, or the form without JS)
 *   GET  /custom-theme.css       the saved theme's stylesheet (Theme::toCss())
 *
 * The builder is a development tool: this demo only allows it from this computer. In an
 * application, put it behind your authorization or a local-only route, and save themes in
 * a file or your database.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\ThemeBuilder;
use Caelrik\Ui\Theme\Theme;

/** @var string $path */

$local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$savedTheme = isset($_SESSION['theme']) ? Theme::fromArray($_SESSION['theme']) : null;

if ($path === '/custom-theme.css') {
    header('Content-Type: text/css');
    echo $savedTheme?->toCss() ?? '';
    exit;
}

if ($path === '/theme-builder/save' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['_token'] ?? '';
    if (!$local || !hash_equals($_SESSION['csrf'], (string) $token)) {
        http_response_code(403);
        exit('Not allowed.');
    }
    try {
        $saved = ThemeBuilder::fromRequest($_POST, (string) file_get_contents('php://input'));
    } catch (InvalidArgumentException $exception) {
        http_response_code(422);
        exit($exception->getMessage());
    }
    $_SESSION['theme'] = $saved->toArray();

    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        header('Content-Type: application/json');
        echo json_encode(['data' => $saved->toArray(), 'meta' => []]);
    } else {
        header('Location: /?custom=1', true, 303); // without JavaScript: show the saved theme
    }
    exit;
}

if ($path === '/theme-builder' && !$local) {
    http_response_code(403);
    exit('The theme builder is only available from this computer.');
}
