#!/usr/bin/env bash
#
# Tests du contrat de l'API v2 (TP Webservice).
# Vérifie l'enveloppe data/meta, la pagination, le filtre et le format d'erreur.
#
# Usage :
#   BASE=http://localhost:8000/api/v2 ./tests/v2.sh
#   OUT=/tmp/api-v2 ./tests/v2.sh

set -u

BASE="${BASE:-http://localhost:8000/api/v2}"
OUT="${OUT:-${TMPDIR:-/tmp}/api-v2}"
mkdir -p "$OUT"

appel() {
  local nom="$1"
  shift
  local code
  code=$(curl -s -o "$OUT/$nom.json" -w '%{http_code}' "$@")
  printf '%-24s %s\n' "$nom" "$code"
}

appel liste           "$BASE/commandes"
appel page            "$BASE/commandes?page=1&limite=5"
appel filtre          "$BASE/commandes?statut=payee"
appel une             "$BASE/commandes/1"
appel introuvable     "$BASE/commandes/99999"
appel route_inconnue  "$BASE/inconnu"

# Écriture : décommenter quand POST / PUT / DELETE seront implémentés.
# appel creation -X POST "$BASE/commandes" \
#   -H "Content-Type: application/json" \
#   -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
# appel validation -X POST "$BASE/commandes" \
#   -H "Content-Type: application/json" -d '{"client":"","montant":-5}'

echo "Réponses enregistrées dans $OUT"
