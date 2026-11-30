<?php

/**
 * Renders the live demos of the documentation site (npm run docs:demos, run before
 * docs:dev and docs:build):
 *
 *   site/demos/<name>.php            returns a component, or a list of components
 *   site/public/demos/<name>.html    a standalone page with that component (generated)
 *   site/public/demo-assets/              the Caelrik bundle, Bootstrap, jQuery and elFinder (copied)
 *
 * Pages embed a demo with <Demo name="grid" /> and show its code with <<< @/demos/grid.php.
 * Demos run without a server: data is embedded and nothing is saved.
 */

declare(strict_types=1);

use Caelrik\Ui\Assets;
use Caelrik\Ui\Components\AdminLayout;
use Caelrik\Ui\Support\Html;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

$public = __DIR__ . '/../public';

// Copies a directory (the bundle, vendor assets) into the site's public directory.
$copyDirectory = static function (string $from, string $to): void {
    if (!is_dir($from)) {
        fwrite(STDERR, "Missing $from: run npm install and npm run build first.\n");
        exit(1);
    }
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $target = $to . substr($file->getPathname(), strlen($from));
        if (!is_dir(dirname($target))) {
            mkdir(dirname($target), 0755, true);
        }
        copy($file->getPathname(), $target);
    }
};

$copyDirectory($root . '/public', $public . '/demo-assets/caelrik');
$copyDirectory($root . '/node_modules/bootstrap/dist', $public . '/demo-assets/bootstrap');
$copyDirectory($root . '/node_modules/jquery/dist', $public . '/demo-assets/jquery');
copy(__DIR__ . '/runtime.js', $public . '/demo-assets/demo-runtime.js');

// elFinder, for the File Manager's demo: its stylesheet, script, images and sounds.
$elfinder = $root . '/vendor/studio-42/elfinder';
$copyDirectory($elfinder . '/img', $public . '/demo-assets/elfinder/img');
$copyDirectory($elfinder . '/sounds', $public . '/demo-assets/elfinder/sounds');
foreach (['css/elfinder.min.css', 'js/elfinder.min.js'] as $file) {
    if (!is_dir(dirname($public . '/demo-assets/elfinder/' . $file))) {
        mkdir(dirname($public . '/demo-assets/elfinder/' . $file), 0755, true);
    }
    copy($elfinder . '/' . $file, $public . '/demo-assets/elfinder/' . $file);
}

if (!is_dir($public . '/demos')) {
    mkdir($public . '/demos', 0755, true);
}

$count = 0;
foreach (glob(__DIR__ . '/*.php') ?: [] as $file) {
    $name = basename($file, '.php');
    if ($name === 'build') {
        continue;
    }
    $demo = require $file;
    $components = is_array($demo) ? $demo : [$demo];
    $title = ucwords(str_replace('-', ' ', $name));

    // A page layout (AdminLayout) is the whole page: it has its own <main> and <h1>, and it is
    // as tall as the window (min-height: 100vh), so nothing may be added around it. With the
    // usual padding the page would be taller than the window, and the docs' iframe, which
    // grows with its page, would grow forever.
    $layout = count($components) === 1 && $components[0] instanceof AdminLayout;
    $body = '';
    foreach ($components as $component) {
        $body .= $layout ? (string) $component : Html::tag('div', ['class' => 'mb-4'], (string) $component);
    }
    if (!$layout) {
        $body = '<main class="container-fluid p-3">' . "\n"
            . '<h1 class="visually-hidden">' . Html::escape($title) . ' demo</h1>' . "\n"
            . $body . "\n"
            . '</main>';
    }

    $html = '<!doctype html>' . "\n"
        . '<html lang="en">' . "\n"
        . '<head>' . "\n"
        . '<meta charset="utf-8">' . "\n"
        . '<meta name="viewport" content="width=device-width, initial-scale=1">' . "\n"
        . '<title>' . Html::escape($title) . ' — Caelrik UI demo</title>' . "\n"
        . '<link rel="icon" href="data:,">' . "\n"
        . '<link rel="stylesheet" href="../demo-assets/bootstrap/css/bootstrap.min.css">' . "\n"
        . '<script src="../demo-assets/jquery/jquery.min.js" defer></script>' . "\n"
        . '<script src="../demo-assets/bootstrap/js/bootstrap.bundle.min.js" defer></script>' . "\n"
        . Assets::tags('../demo-assets/caelrik') . "\n"
        // After caelrik.css: sets data-bs-theme from ?mode=.
        . '<script src="../demo-assets/demo-runtime.js"></script>' . "\n"
        . '</head>' . "\n"
        . '<body>' . "\n"
        . $body . "\n"
        . '</body>' . "\n"
        . '</html>' . "\n";

    file_put_contents($public . '/demos/' . $name . '.html', $html);
    $count++;
}

echo "Wrote $count demos to site/public/demos\n";
