<?php

/**
 * The File manager page (files.php): elFinder on a folder outside the web root.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Support\Html;

/** @var Caelrik\Ui\Components\FileManager $fileManager */

return [
    'lead' => 'A folder in the system temp directory, outside the web root. Uploads are checked like UploadHandler '
        . 'does (images and PDFs, up to 5 MB), and dotfiles stay hidden.',
    'content' => Card::make('files-card')->body($fileManager)->footer(Html::raw(
        'This demo only allows requests from this computer: use your application\'s authorization instead.',
    )),
];
