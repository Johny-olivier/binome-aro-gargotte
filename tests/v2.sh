#!/usr/bin/env bash

set -euo pipefail
source "$(dirname "$0")/common.sh"

PAYLOAD="{\"customer_id\":$CUSTOMER_ID,\"lines\":[{\"product_id\":$PRODUCT_ID,\"quantity\":1}]}"

# Liste paginée et filtrée
code=$(api_request GET '/api/v2/orders?page=1&limite=5&statut=draft' "$RUN_DIR/v2_liste.json")
assert_status 200 "$code" "GET liste v2"

# Lecture d'une commande
code=$(api_request GET "/api/v2/orders/$ORDER_ID" "$RUN_DIR/v2_une.json")
assert_status 200 "$code" "GET une commande v2"

# Filtre non autorisé
code=$(api_request GET '/api/v2/orders?statut=inconnu' "$RUN_DIR/v2_filtre_invalide.json")
assert_status 400 "$code" "GET filtre invalide v2"

# Route inconnue
code=$(api_request GET /api/v2/inconnu "$RUN_DIR/v2_404.json")
assert_status 404 "$code" "GET route inconnue v2"

# Création d'un brouillon
code=$(api_request POST /api/v2/orders "$RUN_DIR/v2_creation.json" "$PAYLOAD")
assert_status 201 "$code" "POST création v2"
NEW_ID=$(read_json_id "$RUN_DIR/v2_creation.json" v2)
[ -n "$NEW_ID" ] || fail "Identifiant de la commande créée introuvable dans la réponse v2."

# Modification du brouillon créé
code=$(api_request PUT "/api/v2/orders/$NEW_ID" "$RUN_DIR/v2_modification.json" "$PAYLOAD")
assert_status 200 "$code" "PUT modification v2"

# Suppression du brouillon créé
code=$(api_request DELETE "/api/v2/orders/$NEW_ID" "$RUN_DIR/v2_suppression.txt")
assert_status 204 "$code" "DELETE suppression v2"

echo "Tests v2 terminés. Réponses enregistrées dans $RUN_DIR."
