<?php

/**
 * The article page (article.php): a rich text editor, and uploads checked by their content.
 * After a publish, the article is shown above the form.
 */

declare(strict_types=1);

use Caelrik\Ui\Components\Card;
use Caelrik\Ui\Support\Html;

/** @var Caelrik\Ui\Components\Form $articleForm */
/** @var array{title: string, body: string, cover: Caelrik\Ui\Upload\StoredFile, attachments: list<Caelrik\Ui\Upload\StoredFile>}|null $article */

$published = '';
if ($article !== null) {
    $files = Html::escape($article['cover']->originalName) . ' (' . Html::escape($article['cover']->mimeType)
        . ', stored as ' . Html::escape($article['cover']->name) . ')';
    foreach ($article['attachments'] as $file) {
        $files .= '<br>Attachment: ' . Html::escape($file->originalName);
    }
    $published = Html::tag('div', ['class' => 'alert alert-success', 'role' => 'status'], Html::tag(
        'p',
        ['class' => 'mb-2'],
        'Published “' . Html::escape($article['title']) . '”.',
    ) . Html::tag('p', ['class' => 'mb-2 small'], 'Cover: ' . $files)
        // Sanitized by EditorHtml::sanitize(), so it is safe to output as HTML.
        . Html::tag('div', ['class' => 'border rounded p-2 bg-body'], $article['body']));
}

return [
    'lead' => 'Files are uploaded as soon as they are chosen, checked by their content, and claimed when the form '
        . 'is published. The editor\'s HTML is sanitized on the server.',
    'content' => Html::raw($published . Card::make('article-card')->title('New article', 2)->body($articleForm)),
];
