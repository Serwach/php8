#!/usr/bin/env bash
# Uruchamianie demo PHP 8.0–8.5
#
# Użycie:
#   ./run_demos.sh          — wszystkie wersje (60 skryptów)
#   ./run_demos.sh 84       — tylko PHP 8.4 (10 skryptów)
#   ./run_demos.sh 85 07    — tylko php85/07_*.php

set -euo pipefail

VERSION="${1:-}"
SCRIPT="${2:-}"
ROOT="$(cd "$(dirname "$0")" && pwd)"
PHP="${PHP_BIN:-php}"

sep() { printf '%.0s━' {1..60}; echo; }

run_file() {
    local file="$1"
    sep
    echo "  ${file#"$ROOT/"}"
    sep
    "$PHP" "$file"
    echo ""
}

if [[ -n "$VERSION" && -n "$SCRIPT" ]]; then
    FILE=$(ls "$ROOT/php${VERSION}/${SCRIPT}_"*.php 2>/dev/null | head -1 || true)
    if [[ -z "$FILE" ]]; then
        echo "Nie znaleziono: php${VERSION}/${SCRIPT}_*.php"
        exit 1
    fi
    run_file "$FILE"
    exit 0
fi

if [[ -n "$VERSION" ]]; then
    DIRS=("$ROOT/php${VERSION}")
else
    DIRS=("$ROOT/php80" "$ROOT/php81" "$ROOT/php82" "$ROOT/php83" "$ROOT/php84" "$ROOT/php85")
fi

for dir in "${DIRS[@]}"; do
    if [[ ! -d "$dir" ]]; then
        echo "Katalog nie istnieje: $dir"
        continue
    fi
    for f in "$dir"/*.php; do
        [[ -f "$f" ]] || continue
        run_file "$f"
    done
done
