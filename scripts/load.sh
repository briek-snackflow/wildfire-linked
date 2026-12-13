#!/bin/sh
# Zet alle Turtle-bestanden uit data/ in de Solid pod, in de map /wildfire/.
# PUT vervangt een bestand helemaal, dus je hebt nooit dubbele of oude branden.
# Gebruik: sh scripts/load.sh   (de pod moet draaien: docker compose up -d solid)
set -e

POD=${POD:-http://localhost:3070/wildfire}
DATA=${DATA:-$(dirname "$0")/../data}
# De pod aanvaardt enkel zijn eigen naam. Vanuit een andere container heet hij solid, dan sturen we
# de naam localhost:3070 mee in de Host-header (zie compose.prod.yml).
POD_HOST=${POD_HOST:-localhost:3070}

for file in vocab causes vegetation places stations fires; do
    curl --fail --silent --show-error -o /dev/null -X PUT "$POD/$file.ttl" \
        -H "Host: $POD_HOST" -H 'Content-Type: text/turtle' \
        --data-binary "@$DATA/$file.ttl"
    echo "in de pod: $POD/$file.ttl"
done

# De Webmentions (mentions.ttl) en de volgers in de fediverse (followers.ttl) mag load.sh niet
# overschrijven, dus enkel aanmaken als het bestand er nog niet is.
# If-None-Match: * betekent "enkel als er nog niets staat" (anders 412).
for file in mentions followers; do
    status=$(curl --silent -o /dev/null -w '%{http_code}' -X PUT "$POD/$file.ttl" \
        -H "Host: $POD_HOST" -H 'Content-Type: text/turtle' -H 'If-None-Match: *' --data-binary '')
    [ "$status" = 412 ] && echo "bleef staan: $POD/$file.ttl" || echo "in de pod: $POD/$file.ttl (leeg)"
done
