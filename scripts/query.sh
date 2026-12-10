#!/bin/sh
# Voert een SPARQL-query uit een bestand uit via Comunica en toont het resultaat als tabel (CSV).
# Gebruik: sh scripts/query.sh queries/01-tellen.rq
set -e

ENDPOINT=${ENDPOINT:-http://localhost:3071/sparql}

curl --fail --silent --show-error "$ENDPOINT" \
    -H 'Accept: text/csv' \
    --data-urlencode "query@$1"
