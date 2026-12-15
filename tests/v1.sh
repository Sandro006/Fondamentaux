#!/usr/bin/env bash
#
# Tests de non-régression de l'API v1 (TP Webservice).
# Enregistre les réponses pour pouvoir les comparer avec `diff` après chaque
# modification : la v1 ne doit pas changer.
#
# Usage :
#   BASE=http://localhost:8000/api/v1 ./tests/v1.sh
#   OUT=/tmp/ref-v1 ./tests/v1.sh
#
# Adapter les données envoyées au schéma de l'application.

set -u

BASE="${BASE:-http://localhost:8000/api/v1}"
OUT="${OUT:-${TMPDIR:-/tmp}/api-v1}"
mkdir -p "$OUT"

appel() {
  local nom="$1"
  shift
  local code
  code=$(curl -s -o "$OUT/$nom.json" -w '%{http_code}' "$@")
  printf '%-24s %s\n' "$nom" "$code"
}

appel liste           "$BASE/commandes"
appel une             "$BASE/commandes/1"
appel introuvable     "$BASE/commandes/99999"
appel route_inconnue  "$BASE/inconnu"

# Écriture : décommenter quand POST / PUT / DELETE seront implémentés.
# appel creation -X POST "$BASE/commandes" \
#   -H "Content-Type: application/json" \
#   -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'
# appel validation -X POST "$BASE/commandes" \
#   -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
# appel modification -X PUT "$BASE/commandes/1" \
#   -H "Content-Type: application/json" \
#   -d '{"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'
# appel suppression -X DELETE "$BASE/commandes/1"

echo "Réponses enregistrées dans $OUT"
