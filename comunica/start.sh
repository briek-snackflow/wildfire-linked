#!/bin/sh
# De pod aanvaardt enkel adressen die beginnen met http://localhost:3070/. Daarom luistert socat hier op
# localhost:3070 en stuurt elke verbinding door naar de container solid. Voor Comunica is de pod dus
# gewoon http://localhost:3070, en de Host-header klopt.
socat TCP-LISTEN:3070,fork,reuseaddr TCP:solid:3070 &

# De bestanden uit de pod komen als argumenten mee (zie docker-compose.yml).
exec comunica-sparql-http "$@"
