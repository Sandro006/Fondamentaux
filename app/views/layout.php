<?php

declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

/** @var string $base_url */
/** @var string|null $title */
/** @var string|null $head */
/** @var string|null $page */
/** @var array<string, mixed>|null $utilisateur_connecte */
/** @var string|null $csrf_token */
/** @var string|null $breadcrumb */
/** @var string|null $body */
/** @var string|null $scripts */

$pageCourante = isset($page) && is_string($page) ? $page : '';
$titrePage = isset($title) && is_string($title) && $title !== '' ? $title : 'Papeterie';
$utilisateurConnecte = isset($utilisateur_connecte) && is_array($utilisateur_connecte)
    ? $utilisateur_connecte
    : null;
$nomUtilisateur = $utilisateurConnecte !== null && isset($utilisateurConnecte['nom']) && is_string($utilisateurConnecte['nom'])
    ? $utilisateurConnecte['nom']
    : '';
$roleUtilisateur = $utilisateurConnecte !== null && isset($utilisateurConnecte['role']) && is_string($utilisateurConnecte['role'])
    ? $utilisateurConnecte['role']
    : '';
$initiales = strtoupper(mb_substr($nomUtilisateur, 0, 2, 'UTF-8'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= app_e($titrePage) ?></title>
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/maquettes.css">
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/app.css">
    <?= $head ?? '' ?>
</head>
<body>
    <a class="skip-link" href="#contenu">Aller au contenu</a>
    <div class="app">
        <aside class="sidebar">
            <a class="brand" href="<?= app_e($base_url) ?>">
                <span class="brand-mark">P</span>
                <span class="brand-name">Papeterie<small>Gestion</small></span>
            </a>

            <nav class="nav" aria-label="Navigation principale">
                <p class="nav-section">Pilotage</p>
                <?php if ($roleUtilisateur === 'utilisateur') : ?>
                    <a href="<?= app_e($base_url) ?>commandes/nouvelle"
                       class="<?= $pageCourante === 'commandes_nouvelle' ? 'is-active' : '' ?>"
                       <?= $pageCourante === 'commandes_nouvelle' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-label"><?= app_icon('plus') ?><span>Nouvelle commande</span></span>
                    </a>
                <?php else : ?>
                    <a href="<?= app_e($base_url) ?>"
                       class="<?= $pageCourante === 'accueil' ? 'is-active' : '' ?>"
                       <?= $pageCourante === 'accueil' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-label"><?= app_icon('dashboard') ?><span>Tableau de bord</span></span>
                    </a>
                <?php endif; ?>

                <p class="nav-section">Gestion</p>
                <a href="<?= app_e($base_url) ?>posts"
                   class="<?= $pageCourante === 'posts' ? 'is-active' : '' ?>"
                   <?= $pageCourante === 'posts' ? 'aria-current="page"' : '' ?>>
                    <span class="nav-label"><?= app_icon('posts') ?><span>Posts</span></span>
                </a>
                <a href="<?= app_e($base_url) ?>clients"
                   class="<?= $pageCourante === 'clients' ? 'is-active' : '' ?>"
                   <?= $pageCourante === 'clients' ? 'aria-current="page"' : '' ?>>
                    <span class="nav-label"><?= app_icon('clients') ?><span>Clients</span></span>
                </a>
                <a href="<?= app_e($base_url) ?>produits"
                   class="<?= $pageCourante === 'produits' ? 'is-active' : '' ?>"
                   <?= $pageCourante === 'produits' ? 'aria-current="page"' : '' ?>>
                    <span class="nav-label"><?= app_icon('products') ?><span>Produits</span></span>
                </a>
                <a href="<?= app_e($base_url) ?>categories"
                   class="<?= $pageCourante === 'categories' ? 'is-active' : '' ?>"
                   <?= $pageCourante === 'categories' ? 'aria-current="page"' : '' ?>>
                    <span class="nav-label"><?= app_icon('tag') ?><span>Catégories</span></span>
                </a>
                <?php if ($roleUtilisateur === 'gestionnaire') : ?>
                    <a href="<?= app_e($base_url) ?>stock"
                       class="<?= $pageCourante === 'stock' ? 'is-active' : '' ?>"
                       <?= $pageCourante === 'stock' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-label"><?= app_icon('inbox') ?><span>Stock</span></span>
                    </a>
                <?php endif; ?>
                <a href="<?= app_e($base_url) ?>commandes"
                   class="<?= $pageCourante === 'commandes' ? 'is-active' : '' ?>"
                   <?= $pageCourante === 'commandes' ? 'aria-current="page"' : '' ?>>
                    <span class="nav-label"><?= app_icon('orders') ?><span>Commandes</span></span>
                </a>
                <?php if (in_array($roleUtilisateur, ['gestionnaire', 'administrateur'], true)) : ?>
                    <p class="nav-section">Suivi</p>
                    <a href="<?= app_e($base_url) ?>corbeille"
                       class="<?= $pageCourante === 'corbeille' ? 'is-active' : '' ?>"
                       <?= $pageCourante === 'corbeille' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-label"><?= app_icon('trash') ?><span>Corbeille</span></span>
                    </a>
                <?php endif; ?>

                <?php if ($roleUtilisateur === 'administrateur') : ?>
                    <p class="nav-section">Administration</p>
                    <a href="<?= app_e($base_url) ?>admin/utilisateurs"
                       class="<?= $pageCourante === 'admin_utilisateurs' ? 'is-active' : '' ?>"
                       <?= $pageCourante === 'admin_utilisateurs' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-label"><?= app_icon('shield') ?><span>Utilisateurs &amp; rôles</span></span>
                    </a>
                    <a href="<?= app_e($base_url) ?>admin/emails"
                       class="<?= $pageCourante === 'admin_emails' ? 'is-active' : '' ?>"
                       <?= $pageCourante === 'admin_emails' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-label"><?= app_icon('mail') ?><span>E-mails simulés</span></span>
                    </a>
                <?php endif; ?>

                <?php if ($utilisateurConnecte !== null) : ?>
                    <p class="nav-section">Compte</p>
                    <a href="<?= app_e($base_url) ?>profil"
                       class="<?= $pageCourante === 'profil' ? 'is-active' : '' ?>"
                       <?= $pageCourante === 'profil' ? 'aria-current="page"' : '' ?>>
                        <span class="nav-label"><?= app_icon('user') ?><span>Mon profil</span></span>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="sidebar-user">
                <?php if ($utilisateurConnecte !== null) : ?>
                    <span class="avatar"><?= app_e($initiales) ?></span>
                    <span class="sidebar-user-info">
                        <strong><?= app_e($nomUtilisateur) ?></strong>
                        <small><?= app_e($roleUtilisateur) ?></small>
                    </span>
                    <form class="logout-form" method="post" action="<?= app_e($base_url) ?>deconnexion">
                        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token ?? '') ?>">
                        <button type="submit" class="logout">
                            <?= app_icon('logout', 14) ?>
                            <span>Quitter</span>
                        </button>
                    </form>
                <?php else : ?>
                    <a class="logout" href="<?= app_e($base_url) ?>connexion">
                        <?= app_icon('login', 14) ?>
                        <span>Se connecter</span>
                    </a>
                <?php endif; ?>
            </div>
        </aside>

        <div class="main">
            <header class="topbar">
                <div class="breadcrumb">
                    <?php if (isset($breadcrumb) && is_string($breadcrumb) && $breadcrumb !== '') : ?>
                        <?= $breadcrumb ?>
                    <?php else : ?>
                        <a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
                            <?= app_icon('home', 14) ?>
                            <span>Accueil</span>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="topbar-actions">
                    <?php if ($utilisateurConnecte !== null) : ?>
                        <span class="badge badge-role badge-plain"><?= app_e($roleUtilisateur) ?></span>
                        <div class="topbar-user">
                            <span class="avatar avatar-sm"><?= app_e($initiales) ?></span>
                            <span><?= app_e($nomUtilisateur) ?></span>
                        </div>
                    <?php else : ?>
                        <a class="btn btn-secondary btn-sm" href="<?= app_e($base_url) ?>connexion">
                            <?= app_icon('login', 15) ?>
                            <span>Connexion</span>
                        </a>
                    <?php endif; ?>
                </div>
            </header>

            <main class="content" id="contenu">
                <?php if ($utilisateurConnecte !== null && ($utilisateurConnecte['email_verifie'] ?? true) !== true) : ?>
                    <div class="alert alert-warning" role="status" style="margin-bottom: 16px;">
                        <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
                        <div>
                            Votre adresse e-mail n'est pas vérifiée : les actions d'écriture sont bloquées.
                            <a href="<?= app_e($base_url) ?>verification-email">Gérer la vérification</a>.
                        </div>
                    </div>
                <?php endif; ?>
                <?= $body ?? '' ?>
            </main>
        </div>
    </div>
    <?= $scripts ?? '' ?>
</body>
</html>
