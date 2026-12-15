<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $app_env */
/** @var list<array{id: int, categorie_id: int, categorie_nom: string, reference: string, nom: string, description: string|null, prix_unitaire: float, stock: int, seuil_alerte: int}> $produits */

$titrePage = 'Papeterie — Gestion moderne de votre papeterie';
$listeProduits = isset($produits) && is_array($produits) ? $produits : [];
$categoriesProduits = [];
foreach ($listeProduits as $prod) {
    $catNom = isset($prod['categorie_nom']) ? (string) $prod['categorie_nom'] : '';
    if ($catNom !== '' && !in_array($catNom, $categoriesProduits, true)) {
        $categoriesProduits[] = $catNom;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Papeterie : gérez clients, catalogue, commandes et stock depuis un seul outil rapide et moderne.">
    <title><?= app_e($titrePage) ?></title>
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/maquettes.css">
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/app.css">
    <link rel="stylesheet" href="<?= app_e($base_url) ?>assets/landing.css">
</head>
<body class="landing">
    <div class="scroll-progress" id="scroll-progress" aria-hidden="true"></div>
    <a class="skip-link" href="#contenu">Aller au contenu</a>

    <header class="landing-nav" id="landing-nav">
        <a class="brand" href="<?= app_e($base_url) ?>">
            <span class="brand-mark">P</span>
            <span class="brand-name">Papeterie<small>Gestion</small></span>
        </a>
        <nav class="landing-nav-links" aria-label="Navigation">
            <a href="#produits">Produits</a>
            <a href="#fonctionnalites">Fonctionnalités</a>
            <a href="#apercu">En images</a>
            <a href="#roles">Rôles</a>
            <a href="#faq">FAQ</a>
        </nav>
        <div class="landing-nav-actions">
            <a class="btn btn-secondary btn-sm" href="<?= app_e($base_url) ?>connexion">
                <?= app_icon('login', 15) ?>
                <span>Connexion</span>
            </a>
            <a class="btn btn-primary btn-sm" href="<?= app_e($base_url) ?>inscription">
                <?= app_icon('user-plus', 15) ?>
                <span>Créer un compte</span>
            </a>
        </div>
    </header>

    <main id="contenu">
        <!-- HERO SPLIT -->
        <section class="landing-hero">
            <div class="landing-hero-bg" aria-hidden="true">
                <span class="hero-orb hero-orb-1"></span>
                <span class="hero-orb hero-orb-2"></span>
                <span class="hero-grid-pattern"></span>
            </div>

            <div class="landing-hero-container">
                <div class="landing-hero-content">
                    <span class="landing-badge hero-anim" style="--delay: 0ms;">
                        <span class="badge-dot"></span>
                        Plateforme de gestion tout-en-un
                    </span>
                    <h1 class="hero-anim" style="--delay: 90ms;">
                        Pilotez votre papeterie<br>
                        avec <span class="text-gradient">clarté et vitesse.</span>
                    </h1>
                    <p class="landing-lead hero-anim" style="--delay: 180ms;">
                        Clients, catalogue, commandes et niveaux de stock réunis dans une interface
                        épurée. Oubliez les tableurs dispersés et suivez votre activité en temps réel.
                    </p>
                    <div class="landing-cta hero-anim" style="--delay: 260ms;">
                        <a class="btn btn-primary btn-lg btn-shine" href="<?= app_e($base_url) ?>inscription">
                            <?= app_icon('user-plus', 17) ?>
                            <span>Commencer gratuitement</span>
                        </a>
                        <a class="btn btn-secondary btn-lg" href="<?= app_e($base_url) ?>connexion">
                            <?= app_icon('login', 17) ?>
                            <span>J'ai déjà un compte</span>
                        </a>
                    </div>
                    <ul class="landing-reassurance hero-anim" style="--delay: 340ms;">
                        <li><?= app_icon('check', 14) ?><span>Prise en main en 3 minutes</span></li>
                        <li><?= app_icon('check', 14) ?><span>Accès par rôle sécurisés</span></li>
                        <li><?= app_icon('check', 14) ?><span>Zéro tableur requis</span></li>
                    </ul>
                </div>

                <div class="landing-hero-visual hero-anim" style="--delay: 200ms;">
                    <div class="hero-image-frame">
                        <img
                            src="<?= app_e($base_url) ?>assets/images/hero-papeterie.jpg"
                            alt="Espace de travail moderne de papeterie avec tablette de gestion et fournitures organisées"
                            width="1200"
                            height="900"
                            loading="eager"
                        >
                    </div>
                    <div class="hero-float-card hero-float-top" aria-hidden="true">
                        <span class="float-icon float-icon-teal"><?= app_icon('trending-up', 18) ?></span>
                        <div>
                            <span class="float-label">Chiffre du mois</span>
                            <strong class="float-value">+28,4 %</strong>
                        </div>
                    </div>
                    <div class="hero-float-card hero-float-bottom" aria-hidden="true">
                        <span class="float-icon float-icon-blue"><?= app_icon('products', 18) ?></span>
                        <div>
                            <span class="float-label">Alertes stock</span>
                            <strong class="float-value">Synchronisé</strong>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- RUBAN ANIME -->
        <div class="landing-marquee" aria-hidden="true">
            <div class="marquee-track">
                <span class="marquee-item"><span class="marquee-dot"></span>Gestion des stocks en direct</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Commandes sans ressaisie</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Alertes de réapprovisionnement</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Fiches clients centralisées</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Accès multi-rôles sécurisés</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Tableau de bord instantané</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Gestion des stocks en direct</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Commandes sans ressaisie</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Alertes de réapprovisionnement</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Fiches clients centralisées</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Accès multi-rôles sécurisés</span>
                <span class="marquee-item"><span class="marquee-dot"></span>Tableau de bord instantané</span>
            </div>
        </div>

        <!-- BANDEAU CHIFFRES CLES -->
        <section class="landing-metrics" aria-label="Indicateurs clés">
            <div class="landing-metrics-inner">
                <div class="metric-item reveal">
                    <strong class="metric-value" data-count="3" data-suffix=" min">3 min</strong>
                    <span class="metric-label">Pour créer votre espace et démarrer</span>
                </div>
                <div class="metric-item reveal" style="--delay: 80ms;">
                    <strong class="metric-value" data-count="40" data-prefix="+" data-suffix=" %">+40 %</strong>
                    <span class="metric-label">De temps gagné sur le suivi des commandes</span>
                </div>
                <div class="metric-item reveal" style="--delay: 160ms;">
                    <strong class="metric-value" data-count="100" data-suffix=" %">100 %</strong>
                    <span class="metric-label">Visibilité en direct sur vos stocks critiques</span>
                </div>
                <div class="metric-item reveal" style="--delay: 240ms;">
                    <strong class="metric-value" data-count="3">3</strong>
                    <span class="metric-label">Niveaux d'accès dédiés à votre équipe</span>
                </div>
            </div>
        </section>

        <!-- LISTE DES PRODUITS A COMMANDER -->
        <section class="landing-section" id="produits">
            <div class="landing-section-head reveal">
                <span class="eyebrow-pill">Catalogue en ligne</span>
                <h2>Produits disponibles à commander</h2>
                <p>Consultez nos fournitures en stock et passez commande en quelques clics depuis votre espace.</p>
            </div>

            <?php if ($listeProduits === []): ?>
                <div class="products-empty reveal">
                    <span class="landing-card-icon icon-teal"><?= app_icon('products', 24) ?></span>
                    <h3>Catalogue en cours de préparation</h3>
                    <p>Connectez-vous ou créez un compte pour ajouter et commander vos premiers articles.</p>
                    <a class="btn btn-primary" href="<?= app_e($base_url) ?>inscription">Créer un compte</a>
                </div>
            <?php else: ?>
                <div class="products-toolbar reveal" data-products-filter>
                    <div class="products-search">
                        <?= app_icon('search', 16) ?>
                        <input
                            type="search"
                            id="landing-product-search"
                            placeholder="Rechercher un produit ou une référence…"
                            aria-label="Rechercher un produit"
                        >
                    </div>
                    <?php if ($categoriesProduits !== []): ?>
                        <div class="products-cats" role="group" aria-label="Filtrer par catégorie">
                            <button type="button" class="cat-pill is-active" data-cat-filter="all">Tout</button>
                            <?php foreach ($categoriesProduits as $cat): ?>
                                <button type="button" class="cat-pill" data-cat-filter="<?= app_e($cat) ?>">
                                    <?= app_e($cat) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <span class="products-count" id="landing-products-count">
                        <?= app_e((string) count($listeProduits)) ?> article<?= count($listeProduits) > 1 ? 's' : '' ?>
                    </span>
                </div>

                <?php
                $premierProduit = $listeProduits[0];
                $premierStock = (int) $premierProduit['stock'];
                $premierSeuil = max(1, (int) $premierProduit['seuil_alerte']);
                if ($premierStock <= 0) {
                    $premierStockClasse = 'stock-out';
                    $premierStockLibelle = 'Rupture';
                    $premierStockPct = 0;
                } elseif ($premierStock <= $premierSeuil) {
                    $premierStockClasse = 'stock-low';
                    $premierStockLibelle = 'Stock limité · ' . $premierStock;
                    $premierStockPct = min(100, max(15, (int) round(($premierStock / ($premierSeuil * 3)) * 100)));
                } else {
                    $premierStockClasse = 'stock-ok';
                    $premierStockLibelle = 'En stock · ' . $premierStock;
                    $premierStockPct = min(100, max(45, (int) round(($premierStock / ($premierSeuil * 3)) * 100)));
                }
                ?>
                <div class="products-split reveal" id="landing-products-split">
                    <div class="products-master" id="landing-products-grid" role="listbox" aria-label="Liste des produits">
                        <?php foreach ($listeProduits as $index => $produit): ?>
                            <?php
                            $stock = (int) $produit['stock'];
                            $seuil = max(1, (int) $produit['seuil_alerte']);
                            if ($stock <= 0) {
                                $stockClasse = 'stock-out';
                                $stockLibelle = 'Rupture';
                                $stockPct = 0;
                            } elseif ($stock <= $seuil) {
                                $stockClasse = 'stock-low';
                                $stockLibelle = 'Stock limité · ' . $stock;
                                $stockPct = min(100, max(15, (int) round(($stock / ($seuil * 3)) * 100)));
                            } else {
                                $stockClasse = 'stock-ok';
                                $stockLibelle = 'En stock · ' . $stock;
                                $stockPct = min(100, max(45, (int) round(($stock / ($seuil * 3)) * 100)));
                            }
                            $prixFormate = number_format((float) $produit['prix_unitaire'], 0, ',', ' ');
                            $description = !empty($produit['description'])
                                ? (string) $produit['description']
                                : 'Article de papeterie disponible à la commande pour votre équipe ou vos clients.';
                            ?>
                            <button
                                type="button"
                                class="product-list-item<?= $index === 0 ? ' is-active' : '' ?>"
                                role="option"
                                aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"
                                data-product-name="<?= app_e(strtolower($produit['nom'] . ' ' . $produit['reference'])) ?>"
                                data-product-cat="<?= app_e($produit['categorie_nom']) ?>"
                                data-detail-title="<?= app_e($produit['nom']) ?>"
                                data-detail-ref="<?= app_e($produit['reference']) ?>"
                                data-detail-cat="<?= app_e($produit['categorie_nom']) ?>"
                                data-detail-desc="<?= app_e($description) ?>"
                                data-detail-price="<?= app_e($prixFormate) ?>"
                                data-detail-stock-label="<?= app_e($stockLibelle) ?>"
                                data-detail-stock-class="<?= app_e($stockClasse) ?>"
                                data-detail-stock-pct="<?= app_e((string) $stockPct) ?>"
                            >
                                <span class="pli-main">
                                    <span class="pli-top">
                                        <span class="pli-cat"><?= app_e($produit['categorie_nom']) ?></span>
                                        <span class="pli-ref">Réf. <?= app_e($produit['reference']) ?></span>
                                    </span>
                                    <strong class="pli-title"><?= app_e($produit['nom']) ?></strong>
                                </span>
                                <span class="pli-side">
                                    <strong class="pli-price"><?= app_e($prixFormate) ?> Ar</strong>
                                    <span class="pli-stock <?= app_e($stockClasse) ?>">
                                        <span class="stock-dot" aria-hidden="true"></span>
                                        <?= app_e($stockLibelle) ?>
                                    </span>
                                </span>
                            </button>
                        <?php endforeach; ?>

                        <p class="products-no-match" id="landing-products-empty" hidden>
                            Aucun produit ne correspond à votre recherche.
                        </p>
                    </div>

                    <aside class="products-detail-panel" id="landing-product-detail" aria-live="polite">
                        <div class="detail-visual-header">
                            <span class="detail-cat" id="detail-cat"><?= app_e($premierProduit['categorie_nom']) ?></span>
                            <span class="product-stock <?= app_e($premierStockClasse) ?>" id="detail-stock-badge">
                                <span class="stock-dot" aria-hidden="true"></span>
                                <span id="detail-stock-label"><?= app_e($premierStockLibelle) ?></span>
                            </span>
                            <div class="detail-emblem" aria-hidden="true">
                                <?= app_icon('products', 34) ?>
                            </div>
                        </div>

                        <div class="detail-body">
                            <span class="detail-ref">Réf. <span id="detail-ref"><?= app_e($premierProduit['reference']) ?></span></span>
                            <h3 class="detail-title" id="detail-title"><?= app_e($premierProduit['nom']) ?></h3>
                            <p class="detail-desc" id="detail-desc">
                                <?= app_e(!empty($premierProduit['description']) ? (string) $premierProduit['description'] : 'Article de papeterie disponible à la commande pour votre équipe ou vos clients.') ?>
                            </p>

                            <div class="detail-stock-meter">
                                <div class="detail-meter-head">
                                    <span>Disponibilité en stock</span>
                                    <span id="detail-stock-text"><?= app_e($premierStockLibelle) ?></span>
                                </div>
                                <div class="product-stock-bar detail-bar">
                                    <span
                                        class="product-stock-fill <?= app_e($premierStockClasse) ?>"
                                        id="detail-stock-fill"
                                        style="width: <?= app_e((string) $premierStockPct) ?>%;"
                                    ></span>
                                </div>
                            </div>

                            <div class="detail-footer">
                                <div class="detail-price">
                                    <span>Prix unitaire</span>
                                    <strong><span id="detail-price"><?= app_e(number_format((float) $premierProduit['prix_unitaire'], 0, ',', ' ')) ?></span> <small>Ar</small></strong>
                                </div>
                                <a class="btn btn-primary btn-lg btn-shine detail-order-btn" href="<?= app_e($base_url) ?>connexion">
                                    <span>Commander cet article</span>
                                    <?= app_icon('arrow-right', 16) ?>
                                </a>
                            </div>
                        </div>
                    </aside>
                </div>

                <div class="products-footer-cta reveal">
                    <p>Accédez à l'ensemble du catalogue, aux remises et au suivi de livraison depuis votre espace.</p>
                    <a class="btn btn-primary" href="<?= app_e($base_url) ?>inscription">
                        <?= app_icon('user-plus', 16) ?>
                        <span>Ouvrir un compte pour commander</span>
                    </a>
                </div>
            <?php endif; ?>
        </section>

        <!-- FONCTIONNALITES BENTO -->
        <section class="landing-section landing-section-dark" id="fonctionnalites">
            <div class="landing-section-head reveal">
                <span class="eyebrow-pill">Fonctionnalités</span>
                <h2>Tout ce qu'il faut pour vendre et suivre</h2>
                <p>Une suite cohérente qui couvre le quotidien d'une papeterie, de la fiche client à l'expédition.</p>
            </div>
            <div class="landing-grid">
                <article class="landing-card reveal" style="--delay: 0ms;">
                    <span class="landing-card-icon icon-teal"><?= app_icon('clients', 22) ?></span>
                    <h3>Clients centralisés</h3>
                    <p>Coordonnées, historique d'achats et commandes associées accessibles en un seul clic.</p>
                </article>
                <article class="landing-card reveal" style="--delay: 70ms;">
                    <span class="landing-card-icon icon-blue"><?= app_icon('products', 22) ?></span>
                    <h3>Catalogue &amp; seuils</h3>
                    <p>Références, catégories, prix et alertes de réapprovisionnement pour éviter toute rupture.</p>
                </article>
                <article class="landing-card reveal" style="--delay: 140ms;">
                    <span class="landing-card-icon icon-indigo"><?= app_icon('orders', 22) ?></span>
                    <h3>Commandes fluides</h3>
                    <p>Enregistrez et suivez chaque commande, de la préparation à la livraison, sans ressaisie.</p>
                </article>
                <article class="landing-card reveal" style="--delay: 210ms;">
                    <span class="landing-card-icon icon-teal"><?= app_icon('trending-up', 22) ?></span>
                    <h3>Tableau de bord clair</h3>
                    <p>Chiffre d'affaires, volume de commandes et produits en tension : décidez avec les bons chiffres.</p>
                </article>
                <article class="landing-card reveal" style="--delay: 280ms;">
                    <span class="landing-card-icon icon-blue"><?= app_icon('shield', 22) ?></span>
                    <h3>Rôles et permissions</h3>
                    <p>Administrateur, gestionnaire ou vendeur : chacun dispose uniquement des outils dont il a besoin.</p>
                </article>
                <article class="landing-card reveal" style="--delay: 350ms;">
                    <span class="landing-card-icon icon-indigo"><?= app_icon('inbox', 22) ?></span>
                    <h3>Activité en continu</h3>
                    <p>Retrouvez les derniers mouvements de stock et commandes récentes pour garder le contrôle.</p>
                </article>
            </div>
        </section>

        <!-- SECTION EN IMAGES -->
        <section class="landing-section landing-section-alt" id="apercu">
            <div class="landing-section-head reveal">
                <span class="eyebrow-pill">Conçu pour le terrain</span>
                <h2>Du rayon au comptoir, sans friction</h2>
                <p>Une ergonomie pensée pour les équipes en boutique comme pour la gestion administrative.</p>
            </div>

            <div class="showcase-grid">
                <article class="showcase-card reveal" style="--delay: 0ms;">
                    <div class="showcase-media">
                        <img
                            src="<?= app_e($base_url) ?>assets/images/feature-stock.jpg"
                            alt="Rayonnage moderne de papeterie parfaitement classé par catégories"
                            width="1000"
                            height="750"
                            loading="lazy"
                        >
                        <span class="showcase-tag">Gestion des stocks</span>
                    </div>
                    <div class="showcase-body">
                        <h3>Anticipez les ruptures avant qu'elles n'arrivent</h3>
                        <p>
                            Définissez des seuils d'alerte par article et visualisez instantanément
                            les cahiers, stylos ou ramettes à recommander en priorité.
                        </p>
                        <ul class="showcase-list">
                            <li><?= app_icon('check', 15) ?><span>Classement par catégories personnalisées</span></li>
                            <li><?= app_icon('check', 15) ?><span>Mise à jour automatique après chaque vente</span></li>
                        </ul>
                    </div>
                </article>

                <article class="showcase-card reveal" style="--delay: 140ms;">
                    <div class="showcase-media">
                        <img
                            src="<?= app_e($base_url) ?>assets/images/feature-equipe.jpg"
                            alt="Comptoir de papeterie épuré équipé d'une tablette de vente"
                            width="1000"
                            height="750"
                            loading="lazy"
                        >
                        <span class="showcase-tag">Équipe &amp; Comptoir</span>
                    </div>
                    <div class="showcase-body">
                        <h3>Un accueil client rapide et structuré</h3>
                        <p>
                            Retrouvez un client professionnel ou particulier en deux secondes,
                            créez sa commande et éditez son suivi sans ralentir le passage en caisse.
                        </p>
                        <ul class="showcase-list">
                            <li><?= app_icon('check', 15) ?><span>Recherche instantanée dans le catalogue</span></li>
                            <li><?= app_icon('check', 15) ?><span>Historique complet par fiche client</span></li>
                        </ul>
                    </div>
                </article>
            </div>
        </section>

        <!-- SECTION ROLES INTERACTIVE -->
        <section class="landing-section landing-section-dark" id="roles">
            <div class="landing-section-head reveal">
                <span class="eyebrow-pill">Travail d'équipe</span>
                <h2>Une interface adaptée à chaque rôle</h2>
                <p>Sélectionnez un profil pour découvrir son espace de travail quotidien.</p>
            </div>

            <div class="roles-switcher reveal" data-roles-switcher>
                <div class="roles-tabs" role="tablist" aria-label="Profils utilisateurs">
                    <button type="button" class="role-tab is-active" role="tab" aria-selected="true" data-role-target="admin">
                        <?= app_icon('shield', 16) ?>
                        <span>Administrateur</span>
                    </button>
                    <button type="button" class="role-tab" role="tab" aria-selected="false" data-role-target="gestionnaire">
                        <?= app_icon('products', 16) ?>
                        <span>Gestionnaire</span>
                    </button>
                    <button type="button" class="role-tab" role="tab" aria-selected="false" data-role-target="vendeur">
                        <?= app_icon('orders', 16) ?>
                        <span>Vendeur</span>
                    </button>
                </div>

                <div class="roles-panels">
                    <div class="role-panel is-active" data-role-panel="admin">
                        <div class="role-panel-info">
                            <span class="role-badge">Pilotage global</span>
                            <h3>Vision complète sur l'activité et les accès</h3>
                            <p>Supervisez les performances financières, configurez les catégories et gérez les comptes de votre équipe en toute sécurité.</p>
                        </div>
                        <ul class="role-panel-list">
                            <li><?= app_icon('check', 16) ?><span>Tableau de bord chiffre d'affaires et marges</span></li>
                            <li><?= app_icon('check', 16) ?><span>Gestion des utilisateurs et permissions</span></li>
                            <li><?= app_icon('check', 16) ?><span>Contrôle total sur le catalogue et les clients</span></li>
                        </ul>
                    </div>

                    <div class="role-panel" data-role-panel="gestionnaire" hidden>
                        <div class="role-panel-info">
                            <span class="role-badge">Catalogue &amp; Stock</span>
                            <h3>Maîtrisez vos références et réapprovisionnements</h3>
                            <p>Ajoutez de nouveaux produits, ajustez les prix et suivez les alertes de stock bas pour garder des rayons toujours prêts.</p>
                        </div>
                        <ul class="role-panel-list">
                            <li><?= app_icon('check', 16) ?><span>Création et organisation des catégories</span></li>
                            <li><?= app_icon('check', 16) ?><span>Suivi des seuils d'alerte et entrées de stock</span></li>
                            <li><?= app_icon('check', 16) ?><span>Analyse des produits les plus demandés</span></li>
                        </ul>
                    </div>

                    <div class="role-panel" data-role-panel="vendeur" hidden>
                        <div class="role-panel-info">
                            <span class="role-badge">Vente &amp; Relation client</span>
                            <h3>Encaissez et suivez vos clients sans effort</h3>
                            <p>Accédez rapidement aux fiches clients, vérifiez la disponibilité d'un article et enregistrez les commandes au comptoir.</p>
                        </div>
                        <ul class="role-panel-list">
                            <li><?= app_icon('check', 16) ?><span>Création rapide de commandes clients</span></li>
                            <li><?= app_icon('check', 16) ?><span>Consultation en direct du stock disponible</span></li>
                            <li><?= app_icon('check', 16) ?><span>Historique d'achats et coordonnées clients</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>

        <!-- ETAPES DE DEMARRAGE -->
        <section class="landing-section" id="avantages">
            <div class="landing-section-head reveal">
                <span class="eyebrow-pill">Démarrage rapide</span>
                <h2>Moins de paperasse, plus de vente</h2>
                <p>Passez à un outil structuré en trois étapes simples.</p>
            </div>
            <div class="landing-steps">
                <div class="landing-step reveal" style="--delay: 0ms;">
                    <span class="landing-step-num">01</span>
                    <h3>Créez votre compte</h3>
                    <p>Quelques informations suffisent pour ouvrir votre espace de gestion sécurisé.</p>
                </div>
                <div class="landing-step reveal" style="--delay: 100ms;">
                    <span class="landing-step-num">02</span>
                    <h3>Ajoutez clients et produits</h3>
                    <p>Structurez vos catégories, tarifs et seuils d'alerte en quelques minutes.</p>
                </div>
                <div class="landing-step reveal" style="--delay: 200ms;">
                    <span class="landing-step-num">03</span>
                    <h3>Pilotez au quotidien</h3>
                    <p>Commandes, mouvements de stock et indicateurs vous accompagnent en temps réel.</p>
                </div>
            </div>
        </section>

        <!-- FAQ -->
        <section class="landing-section landing-section-alt" id="faq">
            <div class="landing-section-head reveal">
                <span class="eyebrow-pill">Questions fréquentes</span>
                <h2>Besoin d'en savoir plus ?</h2>
            </div>
            <div class="faq-list reveal">
                <details class="faq-item" open>
                    <summary>Faut-il installer un logiciel sur chaque poste ?</summary>
                    <p>Non. Papeterie fonctionne directement depuis votre navigateur web, sur ordinateur comme sur tablette au comptoir.</p>
                </details>
                <details class="faq-item">
                    <summary>Puis-je limiter l'accès de mes vendeurs aux réglages sensibles ?</summary>
                    <p>Oui. Chaque compte dispose d'un rôle précis (Administrateur, Gestionnaire ou Vendeur) afin de cloisonner les actions.</p>
                </details>
                <details class="faq-item">
                    <summary>Comment suis-je prévenu lorsqu'un produit arrive en rupture ?</summary>
                    <p>Chaque fiche produit intègre un seuil d'alerte. Dès que la quantité passe sous ce seuil, l'article remonte sur votre tableau de bord et dans la vue stock.</p>
                </details>
            </div>
        </section>

        <!-- CTA FINAL -->
        <section class="landing-final">
            <div class="landing-final-inner reveal">
                <span class="eyebrow-pill eyebrow-pill-dark">Prêt à démarrer</span>
                <h2>Modernisez la gestion de votre papeterie dès aujourd'hui.</h2>
                <p>Rejoignez les équipes qui gagnent du temps sur chaque commande et chaque inventaire.</p>
                <div class="landing-cta">
                    <a class="btn btn-primary btn-lg btn-shine" href="<?= app_e($base_url) ?>inscription">
                        <?= app_icon('user-plus', 17) ?>
                        <span>Créer un compte</span>
                    </a>
                    <a class="btn btn-secondary btn-lg" href="<?= app_e($base_url) ?>connexion">
                        <?= app_icon('login', 17) ?>
                        <span>Se connecter</span>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-footer-inner">
            <a class="brand" href="<?= app_e($base_url) ?>">
                <span class="brand-mark">P</span>
                <span class="brand-name">Papeterie<small>Gestion</small></span>
            </a>
            <div class="landing-footer-links">
                <a href="#produits">Produits</a>
                <a href="#fonctionnalites">Fonctionnalités</a>
                <a href="#apercu">En images</a>
                <a href="#roles">Rôles</a>
                <a href="#faq">FAQ</a>
            </div>
            <p>Application de gestion de papeterie.</p>
        </div>
    </footer>

    <script src="<?= app_e($base_url) ?>assets/landing.js" nonce="<?= app_e($csp_nonce) ?>" defer></script>
</body>
</html>
