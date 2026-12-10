#!/bin/sh
# Zet alle Turtle-bestanden uit data/ in de Solid pod, in de map /wildfire/.
# PUT vervangt een bestand helemaal, dus je hebt nooit dubbele of oude branden.
# Gebruik: sh scripts/load.sh   (de pod moet draaien: docker compose up -d solid)
set -e

POD=${POD:-http://localhost:3070/wildfire}
DATA=$(dirname "$0")/../data

for file in vocab causes vegetation places fires; do
    curl --fail --silent --show-error -o /dev/null -X PUT "$POD/$file.ttl" \
        -H 'Content-Type: text/turtle' \
        --data-binary "@$DATA/$file.ttl"
    echo "in de pod: $POD/$file.ttl"
done
