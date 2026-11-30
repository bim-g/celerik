<?php

use Caelrik\Ui\Components\FileManager;

// elFinder's connector is answered in the browser (demo-runtime.js), from a sample folder:
// browse, search and preview; changes are not saved. A real one is a PHP endpoint:
// FileManagerConnector::run() (see examples/plain/files.php).
return FileManager::make('demo-files')
    ->title('Demo files')
    ->url('../demo-api/elfinder')
    ->assetsUrl('../demo-assets/elfinder')
    ->height(440);
