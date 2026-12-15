<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var array<int, \App\Model\Post> $posts */

$listePosts = isset($posts) && is_array($posts) ? $posts : [];

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Posts</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Démo technique</p>
        <h1>Posts</h1>
        <p class="page-sub">Chargés via ActiveRecord depuis SimplePdo.</p>
    </div>
</div>

<section class="card">
    <div class="card-head">
        <h2 class="card-title-icon"><?= app_icon('posts', 18) ?><span>Liste</span></h2>
        <span class="muted"><?= count($listePosts) ?> élément(s)</span>
    </div>
    <div class="card-body">
        <?php if ($listePosts === []) : ?>
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('posts', 24) ?></span>
                <h3>Aucun post</h3>
                <p>La table est vide. Exécutez <code>php runway migrate</code> puis ajoutez un post.</p>
            </div>
        <?php else : ?>
            <ul class="post-list">
                <?php foreach ($listePosts as $post) : ?>
                    <li>
                        <a class="post-link" href="<?= app_e($base_url) ?>posts/<?= app_e($post->id) ?>">
                            <?= app_icon('posts', 16) ?>
                            <span><?= app_e($post->title) ?></span>
                        </a>
                        <div class="meta">
                            #<?= app_e($post->id) ?><?= !empty($post->created_at) ? ' · ' . app_e($post->created_at) : '' ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Posts · Papeterie',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
]);
