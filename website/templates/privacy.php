<article class="article">
    <h1><?= e($content['title']) ?></h1>
<?php foreach ($content['sections'] as $section): ?>
    <h2><?= e($section['title']) ?></h2>
    <?= paragraphs($section['text']) ?>
<?php endforeach; ?>
</article>
