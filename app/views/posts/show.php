<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var \App\Model\Post $post */

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>posts">Posts</a>
<span class="sep">/</span>
<span class="current"><?= app_e($post->title) ?></span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Démo technique</p>
        <h1><?= app_e($post->title) ?></h1>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>posts">
            <?= app_icon('arrow-left', 16) ?>
            <span>Tous les posts</span>
        </a>
    </div>
</div>

<section class="card">
    <div class="card-body">
        <p><?= app_e($post->content) ?></p>
        <?php if (!empty($post->created_at)) : ?>
            <p class="muted small">Créé le <?= app_e($post->created_at) ?></p>
        <?php endif; ?>
    </div>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => (string) $post->title . ' · Papeterie',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
]);
