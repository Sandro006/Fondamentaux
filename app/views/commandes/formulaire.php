<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/_helpers.php';

/** @var \flight\template\View $this */
/** @var string $base_url */
/** @var string $csp_nonce */
/** @var string $csrf_token */
/** @var list<array{id:int,nom:string,prenom:?string,email:?string}> $clients */
/** @var list<array{id:int,reference:string,nom:string,prix_unitaire:float,stock:int}> $produits */
/** @var array<string, string> $erreurs */
/** @var array{client_id:string,note:string,lignes:list<array{produit_id:string,quantite:string}>} $valeurs */

$listeClients = isset($clients) && is_array($clients) ? $clients : [];
$listeProduits = isset($produits) && is_array($produits) ? $produits : [];
$listeErreurs = isset($erreurs) && is_array($erreurs) ? $erreurs : [];
$val = isset($valeurs) && is_array($valeurs)
    ? $valeurs
    : ['client_id' => '', 'note' => '', 'lignes' => [['produit_id' => '', 'quantite' => '1']]];
$lignesVal = $val['lignes'] !== [] ? $val['lignes'] : [['produit_id' => '', 'quantite' => '1']];

$produitsParId = [];
foreach ($listeProduits as $prod) {
    $produitsParId[(string) $prod['id']] = $prod;
}

ob_start();
?>
<a href="<?= app_e($base_url) ?>" class="breadcrumb-home">
    <?= app_icon('home', 14) ?>
    <span>Accueil</span>
</a>
<span class="sep">/</span>
<a href="<?= app_e($base_url) ?>commandes">Commandes</a>
<span class="sep">/</span>
<span class="current">Nouvelle commande</span>
<?php
$breadcrumb = (string) ob_get_clean();

ob_start();
?>
<script nonce="<?= app_e($csp_nonce) ?>">
    document.addEventListener('DOMContentLoaded', function () {
        var tbody = document.getElementById('lignes-commande-body');
        var btnAjouter = document.getElementById('ajouter-ligne-btn');
        var template = document.getElementById('ligne-commande-template');
        var form = document.getElementById('form-commande');
        var btnSubmit = document.getElementById('submit-commande-btn');

        function majInfosLigne(row) {
            var select = row.querySelector('.js-produit-select');
            var prixEl = row.querySelector('.js-ligne-prix');
            var stockEl = row.querySelector('.js-ligne-stock');
            var qteInput = row.querySelector('.js-ligne-qte');
            var sousTotalEl = row.querySelector('.js-ligne-soustotal');
            if (!select || !prixEl || !stockEl || !qteInput || !sousTotalEl) {
                return;
            }
            var opt = select.options[select.selectedIndex];
            var prix = opt && opt.dataset.prix ? parseFloat(opt.dataset.prix) : 0;
            var stock = opt && opt.dataset.stock ? parseInt(opt.dataset.stock, 10) : 0;
            var qte = parseInt(qteInput.value, 10);
            if (isNaN(qte) || qte < 0) {
                qte = 0;
            }

            if (select.value === '') {
                prixEl.textContent = '—';
                stockEl.textContent = '—';
                sousTotalEl.textContent = '0 Ar';
            } else {
                prixEl.textContent = prix.toLocaleString('fr-FR') + ' Ar';
                stockEl.textContent = String(stock);
                sousTotalEl.textContent = (prix * qte).toLocaleString('fr-FR') + ' Ar';
            }
            majTotalGlobal();
        }

        function majTotalGlobal() {
            var total = 0;
            tbody.querySelectorAll('tr.js-ligne-row').forEach(function (row) {
                var select = row.querySelector('.js-produit-select');
                var qteInput = row.querySelector('.js-ligne-qte');
                if (!select || !qteInput || select.value === '') {
                    return;
                }
                var opt = select.options[select.selectedIndex];
                var prix = opt && opt.dataset.prix ? parseFloat(opt.dataset.prix) : 0;
                var qte = parseInt(qteInput.value, 10);
                if (!isNaN(qte) && qte > 0) {
                    total += prix * qte;
                }
            });
            var totalEl = document.getElementById('commande-total-estime');
            if (totalEl) {
                totalEl.textContent = total.toLocaleString('fr-FR') + ' Ar';
            }
        }

        function reindexerLignes() {
            tbody.querySelectorAll('tr.js-ligne-row').forEach(function (row, idx) {
                var select = row.querySelector('.js-produit-select');
                var qte = row.querySelector('.js-ligne-qte');
                if (select) {
                    select.name = 'lignes[' + idx + '][produit_id]';
                }
                if (qte) {
                    qte.name = 'lignes[' + idx + '][quantite]';
                }
            });
        }

        function attacherEvenementsLigne(row) {
            var select = row.querySelector('.js-produit-select');
            var qte = row.querySelector('.js-ligne-qte');
            var btnRetirer = row.querySelector('.js-retirer-ligne');
            if (select) {
                select.addEventListener('change', function () { majInfosLigne(row); });
            }
            if (qte) {
                qte.addEventListener('input', function () { majInfosLigne(row); });
            }
            if (btnRetirer) {
                btnRetirer.addEventListener('click', function () {
                    if (tbody.querySelectorAll('tr.js-ligne-row').length > 1) {
                        row.remove();
                        reindexerLignes();
                        majTotalGlobal();
                    }
                });
            }
            majInfosLigne(row);
        }

        if (tbody) {
            tbody.querySelectorAll('tr.js-ligne-row').forEach(attacherEvenementsLigne);
        }

        if (btnAjouter && template && tbody) {
            btnAjouter.addEventListener('click', function () {
                var clone = template.content.cloneNode(true);
                tbody.appendChild(clone);
                reindexerLignes();
                var rows = tbody.querySelectorAll('tr.js-ligne-row');
                attacherEvenementsLigne(rows[rows.length - 1]);
            });
        }

        if (form && btnSubmit) {
            form.addEventListener('submit', function () {
                btnSubmit.disabled = true;
                btnSubmit.textContent = 'Enregistrement…';
            });
        }
    });
</script>
<?php
$scripts = (string) ob_get_clean();

ob_start();
?>
<div class="page-head">
    <div>
        <p class="eyebrow">Ventes</p>
        <h1>Nouvelle commande</h1>
        <p class="page-sub">Le prix unitaire et le total sont calculés côté serveur à partir du catalogue.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= app_e($base_url) ?>commandes">
            <?= app_icon('arrow-left', 15) ?>
            <span>Retour aux commandes</span>
        </a>
    </div>
</div>

<?php if (isset($listeErreurs['general']) || isset($listeErreurs['lignes'])) : ?>
    <div class="alert alert-error" role="alert" style="margin-bottom: 16px;">
        <span class="alert-icon" aria-hidden="true"><?= app_icon('alert', 13) ?></span>
        <div><?= app_e($listeErreurs['general'] ?? $listeErreurs['lignes']) ?></div>
    </div>
<?php endif; ?>

<section class="card">
    <form id="form-commande" class="card-body" method="post" action="<?= app_e($base_url) ?>commandes/nouvelle">
        <input type="hidden" name="csrf_token" value="<?= app_e($csrf_token) ?>">

        <div class="field" style="margin-bottom: 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <label for="client_id">Client <span aria-hidden="true">*</span></label>
                <a class="small" href="<?= app_e($base_url) ?>clients/creer">+ Nouveau client</a>
            </div>
            <select id="client_id" name="client_id" class="select <?= isset($listeErreurs['client_id']) ? 'is-invalid' : '' ?>">
                <option value="">— Sélectionner un client —</option>
                <?php foreach ($listeClients as $cl) : ?>
                    <?php $nomCl = trim($cl['nom'] . ($cl['prenom'] !== null && $cl['prenom'] !== '' ? ' ' . $cl['prenom'] : '')); ?>
                    <option value="<?= app_e((string) $cl['id']) ?>" <?= $val['client_id'] === (string) $cl['id'] ? 'selected' : '' ?>>
                        <?= app_e($nomCl) ?><?= $cl['email'] !== null ? ' (' . app_e($cl['email']) . ')' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($listeErreurs['client_id'])) : ?>
                <p class="field-error" role="alert"><?= app_e($listeErreurs['client_id']) ?></p>
            <?php endif; ?>
        </div>

        <div style="margin-bottom: 16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                <h2 style="font-size:15px;margin:0;">Lignes de commande</h2>
                <button type="button" id="ajouter-ligne-btn" class="btn btn-secondary btn-sm">
                    <?= app_icon('plus', 14) ?>
                    <span>Ajouter une ligne</span>
                </button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Produit</th>
                            <th class="num">Prix catalogue</th>
                            <th class="num">Stock dispo</th>
                            <th style="width:120px;">Quantité</th>
                            <th class="num">Sous-total</th>
                            <th class="actions">Action</th>
                        </tr>
                    </thead>
                    <tbody id="lignes-commande-body">
                        <?php foreach ($lignesVal as $idx => $ligne) : ?>
                            <?php
                            $errProd = $listeErreurs['lignes.' . $idx . '.produit_id'] ?? null;
                            $errQte = $listeErreurs['lignes.' . $idx . '.quantite'] ?? null;
                            $prodSel = $produitsParId[$ligne['produit_id']] ?? null;
                            ?>
                            <tr class="js-ligne-row">
                                <td>
                                    <select name="lignes[<?= app_e((string) $idx) ?>][produit_id]" class="select js-produit-select <?= $errProd !== null ? 'is-invalid' : '' ?>" aria-label="Produit">
                                        <option value="">— Choisir un produit —</option>
                                        <?php foreach ($listeProduits as $prod) : ?>
                                            <option value="<?= app_e((string) $prod['id']) ?>"
                                                    data-prix="<?= app_e((string) $prod['prix_unitaire']) ?>"
                                                    data-stock="<?= app_e((string) $prod['stock']) ?>"
                                                    <?= $ligne['produit_id'] === (string) $prod['id'] ? 'selected' : '' ?>>
                                                <?= app_e($prod['reference']) ?> — <?= app_e($prod['nom']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($errProd !== null) : ?>
                                        <p class="field-error" role="alert"><?= app_e($errProd) ?></p>
                                    <?php endif; ?>
                                </td>
                                <td class="num js-ligne-prix">
                                    <?= $prodSel !== null ? app_e(number_format($prodSel['prix_unitaire'], 0, ',', ' ')) . ' Ar' : '—' ?>
                                </td>
                                <td class="num js-ligne-stock">
                                    <?= $prodSel !== null ? app_e((string) $prodSel['stock']) : '—' ?>
                                </td>
                                <td>
                                    <input type="number"
                                           min="1"
                                           step="1"
                                           name="lignes[<?= app_e((string) $idx) ?>][quantite]"
                                           value="<?= app_e($ligne['quantite']) ?>"
                                           class="input js-ligne-qte <?= $errQte !== null ? 'is-invalid' : '' ?>"
                                           aria-label="Quantité">
                                    <?php if ($errQte !== null) : ?>
                                        <p class="field-error" role="alert"><?= app_e($errQte) ?></p>
                                    <?php endif; ?>
                                </td>
                                <td class="num js-ligne-soustotal">0 Ar</td>
                                <td class="actions">
                                    <button type="button" class="btn btn-secondary btn-sm js-retirer-ligne">Retirer</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="table-total">
                            <td colspan="4">Total estimé (recalculé en base à la validation)</td>
                            <td class="num" id="commande-total-estime">0 Ar</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="field" style="margin-bottom: 18px;">
            <label for="note">Note (facultative)</label>
            <textarea id="note" name="note" rows="2" class="input <?= isset($listeErreurs['note']) ? 'is-invalid' : '' ?>" maxlength="255"><?= app_e($val['note']) ?></textarea>
            <?php if (isset($listeErreurs['note'])) : ?>
                <p class="field-error" role="alert"><?= app_e($listeErreurs['note']) ?></p>
            <?php endif; ?>
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <a class="btn btn-secondary" href="<?= app_e($base_url) ?>commandes">Annuler</a>
            <button type="submit" id="submit-commande-btn" class="btn btn-primary">
                <?= app_icon('check', 15) ?>
                <span>Enregistrer la commande</span>
            </button>
        </div>
    </form>
</section>

<template id="ligne-commande-template">
    <tr class="js-ligne-row">
        <td>
            <select name="lignes[0][produit_id]" class="select js-produit-select" aria-label="Produit">
                <option value="">— Choisir un produit —</option>
                <?php foreach ($listeProduits as $prod) : ?>
                    <option value="<?= app_e((string) $prod['id']) ?>"
                            data-prix="<?= app_e((string) $prod['prix_unitaire']) ?>"
                            data-stock="<?= app_e((string) $prod['stock']) ?>">
                        <?= app_e($prod['reference']) ?> — <?= app_e($prod['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td class="num js-ligne-prix">—</td>
        <td class="num js-ligne-stock">—</td>
        <td>
            <input type="number" min="1" step="1" name="lignes[0][quantite]" value="1" class="input js-ligne-qte" aria-label="Quantité">
        </td>
        <td class="num js-ligne-soustotal">0 Ar</td>
        <td class="actions">
            <button type="button" class="btn btn-secondary btn-sm js-retirer-ligne">Retirer</button>
        </td>
    </tr>
</template>
<?php
$body = (string) ob_get_clean();

$this->render('layout', [
    'title' => 'Nouvelle commande · Commandes · Papeterie',
    'page' => 'commandes',
    'breadcrumb' => $breadcrumb,
    'body' => $body,
    'scripts' => $scripts,
]);
