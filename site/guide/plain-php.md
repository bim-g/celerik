# Plain PHP

Caelrik needs no framework: components are plain PHP objects and `Assets::tags()` writes the asset tags.

## Assets

Copy the bundle to your web root, and again after each update, for example in a deployment script:

```bash
cp -r vendor/caelrik/ui/public public/vendor/caelrik
```

Or skip the copy and load it from the CDN: `Assets::tags(Assets::cdnUrl())` (see [Getting started](./getting-started#or-use-the-cdn-or-npm)).

```php
<?= Caelrik\Ui\Assets::tags('/vendor/caelrik') ?>
<?= Caelrik\Ui\Assets::tags('/vendor/caelrik', customTheme: '/css/acme.css') ?>
<?= Caelrik\Ui\Assets::tags('/vendor/caelrik', nonce: $cspNonce) ?>
```

## A page with a server-side grid

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

use Caelrik\Ui\Assets;
use Caelrik\Ui\Components\Grid;
use Caelrik\Ui\Data\ArrayDataSource;

$grid = Grid::make('people')
    ->caption('People')
    ->url('/people.json')
    ->column('name')
    ->column('email', 'E-mail');

if (parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) === '/people.json') {
    header('Content-Type: application/json');
    echo json_encode($grid->respond(new ArrayDataSource(require 'people.php'), $_GET));
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>People</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <script src="https://cdn.jsdelivr.net/npm/jquery@4.0.0/dist/jquery.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <?= Assets::tags('/vendor/caelrik') ?>
</head>
<body>
<main class="container py-4">
    <?= $grid ?>
</main>
</body>
</html>
```

## Forms and CSRF

Give forms a token and check it with `hash_equals()`. Pass server-side errors and the old input back, so the form shows them:

```php
$form = Form::make('contact')
    ->action('/contact')
    ->csrf($_SESSION['csrf'])
    ->add(Field::email('email')->required(), Field::textarea('message')->required()->minLength(10))
    ->errors($errors)       // ['email' => 'Please enter a valid e-mail address.']
    ->values($_POST);
```

Client-side validation is a convenience only: always validate again on the server.

## The example

`examples/plain/` in the repository is a complete admin application, made only of Caelrik components: an [AdminLayout](../components/admin-layout) with a sidebar menu, a dashboard (stats, a chart, an agenda), and a page for each component: a server-side grid, charts, an editable diagram, an editable calendar, forms with a rich text editor and uploads, a file manager, tabs, a modal and notifications, and the theme builder. A switch in the app bar changes between light and dark mode.

```bash
composer install && npm install && npm run build
php -S localhost:8000 examples/plain/index.php
```
