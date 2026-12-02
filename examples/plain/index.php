<?php

/**
 * Framework-free example: an admin application made of Caelrik UI components, with plain PHP.
 *
 *     composer install && npm install && npm run build
 *     php -S localhost:8000 examples/plain/index.php
 *
 * index.php serves the assets and the endpoints, then one page in the admin layout
 * (layout.php): the dashboard, or a component's page from pages/.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Chart;
use Caelrik\Ui\Components\Grid;
use Caelrik\Ui\Data\ArrayDataSource;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Serve the prebuilt bundle (caelrik.js, caelrik.css, chunks/*) from the package's public/ directory.
if (str_starts_with($path, '/assets/')) {
    $public = realpath(dirname(__DIR__, 2) . '/public');
    $file = realpath($public . '/' . substr($path, strlen('/assets/')));
    $inside = $public !== false && $file !== false && str_starts_with($file, $public . DIRECTORY_SEPARATOR);
    if (!$inside || !is_file($file)) {
        http_response_code(404);
        exit('Asset not found. Run "npm run build" first.');
    }
    $types = ['css' => 'text/css', 'js' => 'text/javascript', 'map' => 'application/json'];
    header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    readfile($file);
    exit;
}

// The example's own look: the admin layout's spacing, cards and sidebar (example.css).
if ($path === '/example.css') {
    header('Content-Type: text/css');
    readfile(__DIR__ . '/example.css');
    exit;
}

// Caelrik's logo, and the documentation's sample pictures, media and PDF its demos show (pages.php).
if ($path === '/logo.svg' || preg_match('~^/(images/carousel|media|files)/[A-Za-z0-9._-]+$~', $path) === 1) {
    $file = dirname(__DIR__, 2) . '/site/public' . $path;
    if (is_file($file)) {
        $types = [
            'svg' => 'image/svg+xml', 'pdf' => 'application/pdf', 'wav' => 'audio/wav', 'vtt' => 'text/vtt',
        ];
        // Served as a static server does: its length, inline, and in parts (Range). PDF.js and
        // the media player read files in parts; a whole PDF sent at once is what download
        // managers catch, so the viewer would get nothing.
        $size = (int) filesize($file);
        $start = 0;
        $end = $size - 1;
        if (preg_match('/^bytes=(\d*)-(\d*)$/', $_SERVER['HTTP_RANGE'] ?? '', $range) === 1) {
            $start = $range[1] === '' ? max(0, $size - (int) $range[2]) : (int) $range[1];
            $end = $range[1] !== '' && $range[2] !== '' ? min((int) $range[2], $size - 1) : $size - 1;
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            http_response_code(206);
            header(sprintf('Content-Range: bytes %d-%d/%d', $start, $end, $size));
        }
        header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
        header('Content-Length: ' . ($end - $start + 1));
        header('Accept-Ranges: bytes');
        header('X-Content-Type-Options: nosniff');
        $handle = fopen($file, 'rb');
        fseek($handle, $start);
        echo $size > 0 ? fread($handle, $end - $start + 1) : '';
        fclose($handle);
        exit;
    }
}

// The demos' requests (an action, a cell edit, a new row, a card moved) are answered as on
// the documentation site: an edit is accepted quietly, anything else with a message. Nothing
// is saved; the example's own pages have real endpoints.
if (str_starts_with($path, '/demo-api/')) {
    $edit = isset($_POST['field']) || isset($_POST['column']) || isset($_POST['values']);
    header('Content-Type: application/json');
    echo $edit ? '{}' : json_encode(['message' => 'Done. This demo saves nothing.']);
    exit;
}

$people = require __DIR__ . '/people.php';

$grid = Grid::make('people')
    ->caption('People')
    ->url('/people.json')
    ->column('id', 'ID', static fn ($column) => $column->searchable(false))
    ->column('name')
    ->column('email', 'E-mail')
    ->column('city')
    ->export('copy', 'csv', 'print');

if ($path === '/people.json') {
    header('Content-Type: application/json');
    echo json_encode($grid->respond(new ArrayDataSource($people), $_GET));
    exit;
}

$perCity = array_count_values(array_column($people, 'city'));
ksort($perCity);

// Its card says what it is: the chart's own title is for screen readers only.
$chart = Chart::make('cities')
    ->type('bar')
    ->title('People per city', visible: false)
    ->labels(array_keys($perCity))
    ->dataset('People', array_values($perCity))
    ->height(280);

session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));

// ?mode=dark or ?mode=light: Bootstrap's color mode. ?custom=1: the theme saved with the
// theme builder, ?custom=0 the default one. Both are remembered for the next pages.
if (isset($_GET['mode'])) {
    $_SESSION['mode'] = $_GET['mode'] === 'dark' ? 'dark' : 'light';
}
if (isset($_GET['custom'])) {
    $_SESSION['custom'] = $_GET['custom'] === '1';
}
$mode = $_SESSION['mode'] ?? 'light';
$customTheme = ($_SESSION['custom'] ?? false) && isset($_SESSION['theme']) ? '/custom-theme.css' : null;

// The endpoints, and the components their pages show.
require __DIR__ . '/calendar.php';
require __DIR__ . '/article.php';
require __DIR__ . '/contact.php';
require __DIR__ . '/ui.php';
require __DIR__ . '/files.php';
require __DIR__ . '/theme-builder.php';

// The pages, in the order of the menu (pages.php). A form posted to its own URL shows its
// page again, with the errors or the result.
$pages = require __DIR__ . '/pages.php';
$current = match ($path) {
    '/contact' => '/forms',
    '/newsletter' => '/modal',
    default => $path,
};

if (!isset($pages[$current])) {
    http_response_code(404);
    $current = null;
}

require __DIR__ . '/layout.php';
