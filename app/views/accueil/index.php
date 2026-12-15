<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var array<string, mixed> $utilisateur */
/** @var array<string, int|float> $indicateurs */
/** @var array{stock_bas: int, ruptures: int, commandes_en_retard: int, delai_retard_jours: int} $alertes */
/** @var list<array{periode: string, ca: float, nb_commandes: int}> $evolution */
/** @var list<array{statut: string, nb: int}> $repartition_statuts */
/** @var list<array{id: int, reference: string, nom: string, quantite_vendue: int, chiffre_affaires: float}> $top_produits */
/** @var list<array{id:int,client_nom:string,client_prenom:?string,statut:string,date_commande:string,total:float}> $commandes_recentes */
/** @var array{periode: string, date_debut: string, date_fin: string, granularite: string} $filtres */
/** @var bool $peut_voir_ca */

$nom = isset($utilisateur['nom']) && is_string($utilisateur['nom']) ? $utilisateur['nom'] : '';
$role = isset($utilisateur['role']) && is_string($utilisateur['role']) ? $utilisateur['role'] : '';
$email = isset($utilisateur['email']) && is_string($utilisateur['email']) ? $utilisateur['email'] : '';

$ca = isset($indicateurs['ca']) ? (float) $indicateurs['ca'] : 0.0;
$commandes = isset($indicateurs['commandes']) ? (int) $indicateurs['commandes'] : 0;
$commandesEnAttente = isset($indicateurs['commandes_en_attente']) ? (int) $indicateurs['commandes_en_attente'] : 0;
$clients = isset($indicateurs['clients']) ? (int) $indicateurs['clients'] : 0;
$stockBas = isset($indicateurs['stock_bas']) ? (int) $indicateurs['stock_bas'] : 0;

$alertesActives = isset($alertes) && is_array($alertes)
    ? $alertes
    : ['stock_bas' => $stockBas, 'ruptures' => 0, 'commandes_en_retard' => 0, 'delai_retard_jours' => 3];
$alerteStockBas = (int) ($alertesActives['stock_bas'] ?? 0);
$alerteRuptures = (int) ($alertesActives['ruptures'] ?? 0);
$alerteEnRetard = (int) ($alertesActives['commandes_en_retard'] ?? 0);
$delaiRetardJours = (int) ($alertesActives['delai_retard_jours'] ?? 3);

$points = isset($evolution) && is_array($evolution) ? $evolution : [];
$statutsRepartition = isset($repartition_statuts) && is_array($repartition_statuts) ? $repartition_statuts : [];
$listeTopProduits = isset($top_produits) && is_array($top_produits) ? $top_produits : [];
$recentes = isset($commandes_recentes) && is_array($commandes_recentes) ? $commandes_recentes : [];
$filtresActifs = isset($filtres) && is_array($filtres)
    ? $filtres
    : ['periode' => 'tout', 'date_debut' => '', 'date_fin' => '', 'granularite' => 'mois'];
$peutVoirCa = !empty($peut_voir_ca);

$formaterStatut = static function (string $statut): array {
    return match ($statut) {
        'payee' => ['Payée', 'badge-info'],
        'livree' => ['Livrée', 'badge-success'],
        'annulee' => ['Annulée', 'badge-danger'],
        default => ['En attente', 'badge-warning'],
    };
};

$formaterNumero = static function (array $cmd): string {
    $ts = strtotime((string) $cmd['date_commande']);
    $annee = $ts !== false ? date('Y', $ts) : date('Y');
    return sprintf('CMD-%s-%03d', $annee, (int) $cmd['id']);
};

$formaterPeriodeLabel = static function (string $periode, string $granularite): string {
    if ($granularite === 'jour') {
        $ts = strtotime($periode);
        return $ts !== false ? date('d/m', $ts) : $periode;
    }
    $ts = strtotime($periode . '-01');
    return $ts !== false ? date('m/Y', $ts) : $periode;
};

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<span class="current">Tableau de bord</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Vue d'ensemble</p>
        <h1>Bonjour <?= app_e($nom) ?></h1>
        <p class="page-sub">Indicateurs alignés sur les listes actives (éléments supprimés exclus).</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>commandes">
            <?= app_icon('orders', 16) ?>
            <span>Commandes</span>
        </a>
        <a class="btn btn-primary" href="<?= app_e($base_url) ?>commandes/nouvelle">
            <?= app_icon('plus', 16) ?>
            <span>Nouvelle commande</span>
        </a>
    </div>
</div>

<section class="card" style="margin-bottom: 18px;">
    <form class="toolbar" method="get" action="<?= app_e($base_url) ?>">
        <span class="toolbar-label">Période</span>
        <div style="display:flex;gap:6px;flex-wrap:wrap;">
            <?php foreach (['tout' => 'Tout', '7j' => '7 jours', '30j' => '30 jours', '90j' => '90 jours'] as $cle => $libelle) : ?>
                <a class="chip <?= $filtresActifs['periode'] === $cle ? 'is-active' : '' ?>"
                   href="<?= app_e($base_url) ?>?periode=<?= app_e($cle) ?>">
                    <?= app_e($libelle) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <input class="input" type="date" name="date_debut" value="<?= app_e($filtresActifs['date_debut']) ?>" aria-label="Date de début">
        <span class="muted small">au</span>
        <input class="input" type="date" name="date_fin" value="<?= app_e($filtresActifs['date_fin']) ?>" aria-label="Date de fin">
        <button type="submit" class="btn btn-secondary btn-sm">Appliquer</button>
    </form>
</section>

<section class="alerts-grid" aria-label="Alertes">
    <?php
    $classeAlerteStock = $alerteRuptures > 0
        ? 'alert-banner-danger'
        : ($alerteStockBas > 0 ? 'alert-banner-warning' : 'alert-banner-ok');
    ?>
    <article class="alert-banner <?= app_e($classeAlerteStock) ?>" role="status">
        <div class="alert-banner-body">
            <span class="alert-banner-icon" aria-hidden="true">
                <?= app_icon($alerteStockBas > 0 ? 'alert-triangle' : 'check', 18) ?>
            </span>
            <div>
                <p class="alert-banner-title">
                    <?= $alerteStockBas > 0 ? 'Alerte stock bas' : 'Stock conforme' ?>
                </p>
                <p class="alert-banner-text">
                    <?php if ($alerteStockBas > 0) : ?>
                        <?= app_e((string) $alerteStockBas) ?> produit(s) sous le seuil d'alerte<?= $alerteRuptures > 0 ? ' (dont ' . app_e((string) $alerteRuptures) . ' en rupture)' : '' ?>.
                    <?php else : ?>
                        Aucun produit sous le seuil d'alerte.
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <a class="btn btn-secondary btn-sm" href="<?= app_e($base_url) ?>produits?alerte=1">
            Voir les produits
        </a>
    </article>

    <?php $classeAlerteRetard = $alerteEnRetard > 0 ? 'alert-banner-warning' : 'alert-banner-ok'; ?>
    <article class="alert-banner <?= app_e($classeAlerteRetard) ?>" role="status">
        <div class="alert-banner-body">
            <span class="alert-banner-icon" aria-hidden="true">
                <?= app_icon($alerteEnRetard > 0 ? 'alert' : 'check', 18) ?>
            </span>
            <div>
                <p class="alert-banner-title">
                    <?= $alerteEnRetard > 0 ? 'Alertes commandes en retard' : 'Commandes à jour' ?>
                </p>
                <p class="alert-banner-text">
                    <?php if ($alerteEnRetard > 0) : ?>
                        <?= app_e((string) $alerteEnRetard) ?> commande(s) ouverte(s) depuis plus de <?= app_e((string) $delaiRetardJours) ?> jours.
                    <?php else : ?>
                        Aucune commande en retard (&gt; <?= app_e((string) $delaiRetardJours) ?> jours).
                    <?php endif; ?>
                </p>
            </div>
        </div>
        <a class="btn btn-secondary btn-sm" href="<?= app_e($base_url) ?>commandes?en_retard=1">
            Voir les commandes
        </a>
    </article>
</section>

<section class="stats stats-dashboard" aria-label="Indicateurs clés">
    <?php if ($peutVoirCa) : ?>
    <article class="card stat">
        <div class="stat-label">
            <?= app_icon('trending-up', 14) ?>
            <span>Chiffre d'affaires</span>
        </div>
        <div class="stat-value"><?= app_e(number_format($ca, 0, ',', ' ')) ?> Ar</div>
        <div class="stat-meta">Commandes payées et livrées</div>
    </article>
    <?php endif; ?>
    <article class="card stat stat-accent">
        <div class="stat-label">
            <?= app_icon('orders', 14) ?>
            <span>Commandes</span>
        </div>
        <div class="stat-value">
            <a href="<?= app_e($base_url) ?>commandes" style="color:inherit;text-decoration:none;">
                <?= app_e((string) $commandes) ?>
            </a>
        </div>
        <div class="stat-meta">Total sur la période</div>
    </article>
    <article class="card stat stat-accent">
        <div class="stat-label">
            <?= app_icon('inbox', 14) ?>
            <span>Commandes en attente</span>
        </div>
        <div class="stat-value"><?= app_e((string) $commandesEnAttente) ?></div>
        <div class="stat-meta">À encaisser ou traiter</div>
    </article>
    <article class="card stat">
        <div class="stat-label">
            <?= app_icon('clients', 14) ?>
            <span>Clients</span>
        </div>
        <div class="stat-value">
            <a href="<?= app_e($base_url) ?>clients" style="color:inherit;text-decoration:none;">
                <?= app_e((string) $clients) ?>
            </a>
        </div>
        <div class="stat-meta">Fiches actives</div>
    </article>
    <article class="card stat">
        <div class="stat-label">
            <?= app_icon('alert-triangle', 14) ?>
            <span>Stock bas</span>
        </div>
        <div class="stat-value">
            <a href="<?= app_e($base_url) ?>produits?alerte=1" style="color:inherit;text-decoration:none;">
                <?= app_e((string) $stockBas) ?>
            </a>
        </div>
        <div class="stat-meta">Sous le seuil d'alerte</div>
    </article>
</section>

<section class="card" style="margin-top: 18px; margin-bottom: 18px;">
    <div class="card-head">
        <div>
            <h2>Évolution <?= $peutVoirCa ? "du chiffre d'affaires" : 'des commandes' ?></h2>
            <span class="muted small">
                Granularité : <?= $filtresActifs['granularite'] === 'jour' ? 'par jour' : 'par mois' ?>
            </span>
        </div>
        <div class="chart-legend" aria-hidden="true">
            <span class="chart-legend-item">
                <span class="chart-swatch chart-swatch-line"></span>
                <span><?= $peutVoirCa ? "Chiffre d'affaires (Ar)" : 'Nombre de commandes' ?></span>
            </span>
        </div>
    </div>
    <div class="card-body">
        <?php if ($points === []) : ?>
            <div class="empty">
                <span class="empty-mark" aria-hidden="true"><?= app_icon('trending-up', 24) ?></span>
                <h3>Aucune donnée sur cette période</h3>
                <p>Aucune commande enregistrée pour la période sélectionnée.</p>
            </div>
        <?php else : ?>
            <?php
            $largeurSvg = 760;
            $hauteurSvg = 230;
            $padGauche = 68;
            $padDroite = 24;
            $padHaut = 24;
            $padBas = 34;
            $zoneW = $largeurSvg - $padGauche - $padDroite;
            $zoneH = $hauteurSvg - $padHaut - $padBas;
            $baseY = $padHaut + $zoneH;

            $maxVal = 0.0;
            foreach ($points as $pt) {
                $val = $peutVoirCa ? $pt['ca'] : (float) $pt['nb_commandes'];
                if ($val > $maxVal) {
                    $maxVal = $val;
                }
            }
            if ($maxVal <= 0.0) {
                $maxVal = 1.0;
            }

            $nbPoints = count($points);
            $coords = [];
            foreach ($points as $idx => $pt) {
                $val = $peutVoirCa ? $pt['ca'] : (float) $pt['nb_commandes'];
                $cx = $nbPoints === 1
                    ? $padGauche + ($zoneW / 2)
                    : $padGauche + ($idx * $zoneW / ($nbPoints - 1));
                $cy = $baseY - (($val / $maxVal) * $zoneH);
                $coords[] = [
                    'x' => $cx,
                    'y' => $cy,
                    'val' => $val,
                    'label' => $formaterPeriodeLabel($pt['periode'], $filtresActifs['granularite']),
                    'nb' => $pt['nb_commandes'],
                    'ca' => $pt['ca'],
                ];
            }

            $lignePath = '';
            $airePath = '';
            if ($nbPoints === 1) {
                $x0 = $padGauche;
                $x1 = $largeurSvg - $padDroite;
                $y0 = $coords[0]['y'];
                $lignePath = sprintf('M %.1f %.1f L %.1f %.1f', $x0, $y0, $x1, $y0);
                $airePath = sprintf('M %.1f %.1f L %.1f %.1f L %.1f %.1f L %.1f %.1f Z', $x0, $baseY, $x0, $y0, $x1, $y0, $x1, $baseY);
            } else {
                $segs = [];
                foreach ($coords as $i => $c) {
                    $segs[] = ($i === 0 ? 'M ' : 'L ') . round($c['x'], 1) . ' ' . round($c['y'], 1);
                }
                $lignePath = implode(' ', $segs);
                $airePath = $lignePath
                    . sprintf(' L %.1f %.1f L %.1f %.1f Z', $coords[$nbPoints - 1]['x'], $baseY, $coords[0]['x'], $baseY);
            }
            ?>
            <div class="chart-scroll">
                <svg class="chart-svg"
                     viewBox="0 0 <?= $largeurSvg ?> <?= $hauteurSvg ?>"
                     role="img"
                     aria-label="Graphique d'évolution en aire">
                    <defs>
                        <linearGradient id="chartAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="var(--brand)" stop-opacity="0.24" />
                            <stop offset="100%" stop-color="var(--brand)" stop-opacity="0.02" />
                        </linearGradient>
                    </defs>

                    <?php for ($g = 0; $g <= 4; $g++) : ?>
                        <?php
                        $yGrille = $padHaut + ($zoneH * $g / 4);
                        $valGrille = $maxVal * (4 - $g) / 4;
                        ?>
                        <line class="chart-grid-line"
                              x1="<?= $padGauche ?>" y1="<?= round($yGrille, 1) ?>"
                              x2="<?= $largeurSvg - $padDroite ?>" y2="<?= round($yGrille, 1) ?>" />
                        <text class="chart-axis-text"
                              x="<?= $padGauche - 10 ?>" y="<?= round($yGrille + 4, 1) ?>"
                              text-anchor="end">
                            <?= app_e($peutVoirCa ? number_format($valGrille, 0, ',', ' ') : (string) round($valGrille)) ?>
                        </text>
                    <?php endfor; ?>

                    <path class="chart-area" d="<?= app_e($airePath) ?>" />
                    <path class="chart-line" d="<?= app_e($lignePath) ?>" />

                    <?php foreach ($coords as $c) : ?>
                        <?php
                        $titreBulle = $c['label'] . ' : ' . ($peutVoirCa ? number_format($c['ca'], 0, ',', ' ') . ' Ar · ' : '') . $c['nb'] . ' commande(s)';
                        ?>
                        <g>
                            <title><?= app_e($titreBulle) ?></title>
                            <circle class="chart-dot" cx="<?= round($c['x'], 1) ?>" cy="<?= round($c['y'], 1) ?>" r="4" />
                            <?php if ($nbPoints <= 12 && $c['val'] > 0) : ?>
                                <text class="chart-value-label"
                                      x="<?= round($c['x'], 1) ?>"
                                      y="<?= round(max(12.0, $c['y'] - 9), 1) ?>"
                                      text-anchor="middle">
                                    <?= app_e($peutVoirCa ? number_format($c['val'], 0, ',', ' ') : (string) (int) $c['val']) ?>
                                </text>
                            <?php endif; ?>
                            <text class="chart-axis-text"
                                  x="<?= round($c['x'], 1) ?>"
                                  y="<?= $hauteurSvg - 10 ?>"
                                  text-anchor="middle">
                                <?= app_e($c['label']) ?>
                            </text>
                        </g>
                    <?php endforeach; ?>
                </svg>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="dashboard-grid" style="margin-bottom: 18px;">
    <section class="card">
        <div class="card-head">
            <h2>Répartition par statut</h2>
            <span class="muted small">Commandes sur la période</span>
        </div>
        <div class="card-body">
            <?php
            $totalStatuts = 0;
            foreach ($statutsRepartition as $st) {
                $totalStatuts += $st['nb'];
            }
            $couleursStatuts = [
                'en_attente' => ['En attente', 'var(--warning)'],
                'payee' => ['Payée', 'var(--info)'],
                'livree' => ['Livrée', 'var(--success)'],
                'annulee' => ['Annulée', 'var(--danger)'],
            ];
            ?>
            <?php if ($totalStatuts === 0) : ?>
                <div class="empty">
                    <span class="empty-mark" aria-hidden="true"><?= app_icon('orders', 24) ?></span>
                    <h3>Aucune commande</h3>
                    <p>Aucune commande sur la période sélectionnée.</p>
                </div>
            <?php else : ?>
                <?php
                $rayon = 54.0;
                $circonference = 2 * M_PI * $rayon;
                $decalage = 0.0;
                ?>
                <div class="donut-layout">
                    <svg class="donut-svg" viewBox="0 0 140 140" role="img" aria-label="Répartition des commandes par statut">
                        <circle cx="70" cy="70" r="<?= $rayon ?>" fill="none" stroke="var(--line-soft)" stroke-width="18" />
                        <?php foreach ($statutsRepartition as $st) : ?>
                            <?php
                            if ($st['nb'] <= 0) {
                                continue;
                            }
                            $part = ($st['nb'] / $totalStatuts) * $circonference;
                            $couleur = $couleursStatuts[$st['statut']][1] ?? 'var(--brand)';
                            ?>
                            <circle cx="70" cy="70" r="<?= $rayon ?>"
                                    fill="none"
                                    stroke="<?= app_e($couleur) ?>"
                                    stroke-width="18"
                                    stroke-dasharray="<?= round($part, 2) ?> <?= round($circonference, 2) ?>"
                                    stroke-dashoffset="<?= round(-$decalage, 2) ?>"
                                    transform="rotate(-90 70 70)" />
                            <?php $decalage += $part; ?>
                        <?php endforeach; ?>
                        <text class="donut-total-num" x="70" y="68" text-anchor="middle"><?= app_e((string) $totalStatuts) ?></text>
                        <text class="donut-total-label" x="70" y="84" text-anchor="middle">commande(s)</text>
                    </svg>
                    <ul class="donut-legend">
                        <?php foreach ($statutsRepartition as $st) : ?>
                            <?php
                            [$libelleSt, $couleurSt] = $couleursStatuts[$st['statut']] ?? [$st['statut'], 'var(--brand)'];
                            $pct = $totalStatuts > 0 ? round(($st['nb'] / $totalStatuts) * 100) : 0;
                            ?>
                            <li>
                                <span class="donut-legend-left">
                                    <span class="donut-dot" style="background: <?= app_e($couleurSt) ?>;"></span>
                                    <span><?= app_e($libelleSt) ?></span>
                                </span>
                                <strong><?= app_e((string) $st['nb']) ?> <span class="muted small">(<?= app_e((string) $pct) ?>%)</span></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Top 5 produits vendus</h2>
            <span class="muted small">Commandes payées & livrées</span>
        </div>
        <div class="card-body">
            <?php if ($listeTopProduits === []) : ?>
                <div class="empty">
                    <span class="empty-mark" aria-hidden="true"><?= app_icon('products', 24) ?></span>
                    <h3>Aucune vente</h3>
                    <p>Aucun produit vendu sur cette période.</p>
                </div>
            <?php else : ?>
                <?php
                $maxTop = 0.0;
                foreach ($listeTopProduits as $tp) {
                    $valTp = $peutVoirCa ? $tp['chiffre_affaires'] : (float) $tp['quantite_vendue'];
                    if ($valTp > $maxTop) {
                        $maxTop = $valTp;
                    }
                }
                if ($maxTop <= 0.0) {
                    $maxTop = 1.0;
                }
                ?>
                <div class="top-bars">
                    <?php foreach ($listeTopProduits as $tp) : ?>
                        <?php
                        $valTp = $peutVoirCa ? $tp['chiffre_affaires'] : (float) $tp['quantite_vendue'];
                        $largeurPct = max(4, min(100, round(($valTp / $maxTop) * 100, 1)));
                        ?>
                        <div>
                            <div class="top-bar-head">
                                <span class="top-bar-name"><?= app_e($tp['nom']) ?> <span class="muted small mono">(<?= app_e($tp['reference']) ?>)</span></span>
                                <span class="top-bar-meta">
                                    <?= app_e((string) $tp['quantite_vendue']) ?> u.
                                    <?php if ($peutVoirCa) : ?>
                                        · <strong><?= app_e(number_format($tp['chiffre_affaires'], 0, ',', ' ')) ?> Ar</strong>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="top-bar-track">
                                <div class="top-bar-fill" style="width: <?= app_e((string) $largeurPct) ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="dashboard-grid">
    <section class="card">
        <div class="card-head">
            <h2>Commandes récentes</h2>
            <a class="small" href="<?= app_e($base_url) ?>commandes">Tout voir</a>
        </div>
        <?php if ($recentes === []) : ?>
            <div class="card-body">
                <div class="empty">
                    <span class="empty-mark" aria-hidden="true"><?= app_icon('inbox', 24) ?></span>
                    <h3>Aucune commande sur cette période</h3>
                    <p>Créez une nouvelle commande ou élargissez la période.</p>
                </div>
            </div>
        <?php else : ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>N°</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th class="num">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentes as $cmd) : ?>
                            <?php
                            [$libelleStatut, $classeBadge] = $formaterStatut($cmd['statut']);
                            $nomClient = trim($cmd['client_nom'] . ($cmd['client_prenom'] !== null && $cmd['client_prenom'] !== '' ? ' ' . $cmd['client_prenom'] : ''));
                            ?>
                            <tr>
                                <td class="mono">
                                    <a href="<?= app_e($base_url) ?>commandes/<?= app_e((string) $cmd['id']) ?>">
                                        <?= app_e($formaterNumero($cmd)) ?>
                                    </a>
                                </td>
                                <td><?= app_e($nomClient) ?></td>
                                <td><span class="badge <?= app_e($classeBadge) ?>"><?= app_e($libelleStatut) ?></span></td>
                                <td class="num"><?= app_e(number_format($cmd['total'], 0, ',', ' ')) ?> Ar</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card-head">
            <h2 class="card-title-icon"><?= app_icon('shield', 18) ?><span>Votre accès</span></h2>
        </div>
        <div class="card-body">
            <dl class="summary-list">
                <div>
                    <dt>Rôle</dt>
                    <dd><?= app_e($role) ?></dd>
                </div>
                <div>
                    <dt>E-mail</dt>
                    <dd><?= app_e($email) ?></dd>
                </div>
            </dl>
        </div>
    </section>
</div>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Tableau de bord · Papeterie',
    'page' => 'accueil',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
]);
