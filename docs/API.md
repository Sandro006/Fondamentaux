# API REST — Papeterie

> État : structure du TP en place. Les routes seront déclarées dans
> `app/config/routes.php` et documentées ici au fur et à mesure de leur
> implémentation.

## Conventions

- Base locale : `http://localhost:8000`
- Version dans l'URL : `/api/v1`, `/api/v2`
- Corps des requêtes et réponses en JSON (`Content-Type: application/json`)
- Ressource principale : `commandes`

## v1

| Verbe | Adresse | Description | Codes |
| --- | --- | --- | --- |
| GET | `/api/v1/commandes` | Liste des commandes | 200 |
| GET | `/api/v1/commandes/{id}` | Détail d'une commande | 200, 404 |
| POST | `/api/v1/commandes` | Création | 201, 400 |
| PUT | `/api/v1/commandes/{id}` | Modification | 200, 400, 404 |
| DELETE | `/api/v1/commandes/{id}` | Suppression | 204, 404 |

> À compléter : un exemple `curl` et sa réponse pour chaque route.

## v2

Mêmes ressources que la v1, avec :

| Verbe | Adresse | Description | Codes |
| --- | --- | --- | --- |
| GET | `/api/v2/commandes?page=1&limite=10&statut=payee` | Liste paginée et filtrable | 200 |
| GET | `/api/v2/commandes/{id}` | Détail | 200, 404 |
| POST | `/api/v2/commandes` | Création | 201, 400 |
| PUT | `/api/v2/commandes/{id}` | Modification | 200, 400, 404 |
| DELETE | `/api/v2/commandes/{id}` | Suppression | 204, 404 |

> À compléter : un exemple `curl` et sa réponse pour chaque route.

## Différences v1 → v2

| # | Changement | v1 | v2 |
| --- | --- | --- | --- |
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom du champ date | `date_cmd` | `date_commande` |
| 3 | Forme du montant | `15000` | `{ "valeur": 15000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=payee` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "...", "message": "...", "champs": {...} } }` |

## Formats d'erreur

v1 :

```json
{ "erreur": "montant : entier positif attendu" }
```

v2 :

```json
{
  "erreur": {
    "code": "VALIDATION",
    "message": "Données invalides",
    "champs": { "montant": "entier positif attendu" }
  }
}
```

## Calendrier

| Étape | Date |
| --- | --- |
| v1 dépréciée (en-têtes `Deprecation`, `Sunset`, `Link`) | à la publication de la v2 |
| Retrait de la v1 (`Sunset`) | mercredi 30 juin 2027, 23:59:59 GMT |

## Migration d'un client v1 vers v2

1. Changer le préfixe d'URL de `/api/v1` en `/api/v2`.
2. Lire la liste dans `data` et la pagination dans `meta`.
3. Remplacer `date_cmd` par `date_commande`.
4. Lire `montant.valeur` et `montant.devise` au lieu de `montant`.
5. Adapter la lecture des erreurs (`erreur.message`, `erreur.champs`).
