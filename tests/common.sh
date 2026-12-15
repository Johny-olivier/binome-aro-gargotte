#!/usr/bin/env bash

set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
API_EMAIL="${API_EMAIL:-gerant@gargotte.fr}"
API_PASSWORD="${API_PASSWORD:-password}"
CUSTOMER_ID="${CUSTOMER_ID:-1}"
PRODUCT_ID="${PRODUCT_ID:-1}"
ORDER_ID="${ORDER_ID:-1}"
RUN_DIR="${RUN_DIR:-/tmp/gargotte-api-tests}"
COOKIE_JAR="$RUN_DIR/cookies.txt"

mkdir -p "$RUN_DIR"

fail() {
    echo "ERREUR : $1" >&2
    exit 1
}

login_for_api() {
    echo "Connexion de test : $API_EMAIL"

    # Chaque script doit commencer avec une nouvelle session.
    rm -f "$COOKIE_JAR"

    curl -sS -c "$COOKIE_JAR" -b "$COOKIE_JAR" \
        "$BASE_URL/login" -o "$RUN_DIR/login.html"

    token=$(grep -o 'name="_token" value="[^"]*"' "$RUN_DIR/login.html" \
        | head -n 1 | sed 's/.*value="//; s/"$//' || true)

    [ -n "$token" ] || fail "Jeton CSRF introuvable sur /login."

    status=$(curl -sS -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
        -o "$RUN_DIR/login-result.html" -w '%{http_code}' \
        --data-urlencode "_token=$token" \
        --data-urlencode "email=$API_EMAIL" \
        --data-urlencode "password=$API_PASSWORD" \
        "$BASE_URL/login")

    case "$status" in
        200|302|303) ;;
        *) fail "Connexion impossible (HTTP $status). Vérifiez les identifiants et la base de démonstration." ;;
    esac
}

api_request() {
    local method="$1"
    local path="$2"
    local output="$3"
    local payload="${4:-}"

    if [ -n "$payload" ]; then
        curl -sS -b "$COOKIE_JAR" -X "$method" \
            -H 'Content-Type: application/json' \
            -d "$payload" -o "$output" -w '%{http_code}' \
            "$BASE_URL$path"
    else
        curl -sS -b "$COOKIE_JAR" -X "$method" \
            -o "$output" -w '%{http_code}' \
            "$BASE_URL$path"
    fi
}

assert_status() {
    local expected="$1"
    local actual="$2"
    local label="$3"

    if [ "$expected" != "$actual" ]; then
        echo "ÉCHEC : $label — attendu HTTP $expected, reçu HTTP $actual." >&2
        exit 1
    fi
    echo "OK : $label (HTTP $actual)"
}

read_json_id() {
    local file="$1"
    local version="$2"

    php -r '
        $data = json_decode(file_get_contents($argv[1]), true);
        if ($argv[2] === "v2") {
            echo $data["data"]["id"] ?? "";
        } else {
            echo $data["id"] ?? "";
        }
    ' "$file" "$version"
}

login_for_api
