#!/usr/bin/env bash

set -euo pipefail
source "$(dirname "$0")/common.sh"

BASE="$BASE_URL/api/v1"
PAYLOAD="{\"customer_id\":$CUSTOMER_ID,\"lines\":[{\"product_id\":$PRODUCT_ID,\"quantity\":1}]}"

# 1. Liste des commandes
code=$(api_request GET /api/v1/orders "$RUN_DIR/v1_liste.json")
assert_status 200 "$code" "GET liste v1"

# 2. Lecture d'une commande existante
code=$(api_request GET "/api/v1/orders/$ORDER_ID" "$RUN_DIR/v1_une.json")
assert_status 200 "$code" "GET une commande v1"

# 3. Commande inexistante
code=$(api_request GET /api/v1/orders/99999999 "$RUN_DIR/v1_404.json")
assert_status 404 "$code" "GET commande absente v1"

# 4. Validation : le client 0 est invalide
code=$(api_request POST /api/v1/orders "$RUN_DIR/v1_validation.json" '{"customer_id":0,"lines":[]}')
assert_status 400 "$code" "POST invalide v1"

# 5. Création d'un brouillon
code=$(api_request POST /api/v1/orders "$RUN_DIR/v1_creation.json" "$PAYLOAD")
assert_status 201 "$code" "POST création v1"
NEW_ID=$(read_json_id "$RUN_DIR/v1_creation.json" v1)
[ -n "$NEW_ID" ] || fail "Identifiant de la commande créée introuvable dans la réponse v1."

# 6. Modification du brouillon créé
code=$(api_request PUT "/api/v1/orders/$NEW_ID" "$RUN_DIR/v1_modification.json" "$PAYLOAD")
assert_status 200 "$code" "PUT modification v1"

# 7. Suppression du brouillon créé
code=$(api_request DELETE "/api/v1/orders/$NEW_ID" "$RUN_DIR/v1_suppression.txt")
assert_status 204 "$code" "DELETE suppression v1"

# Preuve des en-têtes de dépréciation
curl -sS -D "$RUN_DIR/v1_entetes.txt" -o /dev/null -b "$COOKIE_JAR" "$BASE/orders"
grep -qi '^Deprecation: true' "$RUN_DIR/v1_entetes.txt" || fail "En-tête Deprecation absent."
grep -qi '^Sunset: Wed, 30 Jun 2027 23:59:59 GMT' "$RUN_DIR/v1_entetes.txt" || fail "En-tête Sunset absent."
grep -qi '^Link: </api/v2>; rel="successor-version"' "$RUN_DIR/v1_entetes.txt" || fail "En-tête Link absent."

echo "Tests v1 terminés. Réponses enregistrées dans $RUN_DIR."
