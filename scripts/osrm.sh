#!/bin/sh
# Zet een eigen OSRM-server op met het wegennet van België (OpenStreetMap, via Geofabrik) en het
# autoprofiel. Zonder dit script gebruikt de backend de publieke demoserver van OSRM.
#
# Let op: de download is ongeveer 650 MB en de voorbereiding (extract) vraagt een paar GB geheugen
# en enkele minuten. Doe dit niet op een laptop met weinig vrij geheugen.
#
# Gebruik:  sh scripts/osrm.sh
# Daarna:   zet OSRM_URL=http://host.docker.internal:5000 in backend/.env
set -e

IMAGE=ghcr.io/project-osrm/osrm-backend:v6.0.0
DIR=$(cd "$(dirname "$0")/.." && pwd)/osrm
mkdir -p "$DIR"

# 1. Het wegennet van België downloaden (één keer).
if [ ! -f "$DIR/belgium-latest.osm.pbf" ]; then
    curl --fail -L -o "$DIR/belgium-latest.osm.pbf" https://download.geofabrik.de/europe/belgium-latest.osm.pbf
fi

# 2. Voorbereiden met het autoprofiel: wegen eruit halen (extract), opdelen (partition) en de
#    rijtijden per stuk uitrekenen (customize). Dat is het MLD-algoritme van OSRM.
docker run --rm -t -v "$DIR:/data" "$IMAGE" osrm-extract -p /opt/car.lua /data/belgium-latest.osm.pbf
docker run --rm -t -v "$DIR:/data" "$IMAGE" osrm-partition /data/belgium-latest.osrm
docker run --rm -t -v "$DIR:/data" "$IMAGE" osrm-customize /data/belgium-latest.osrm

# 3. De server starten op poort 5000.
docker run -d --name wildfire-osrm --memory 2g -p 5000:5000 -v "$DIR:/data" "$IMAGE" \
    osrm-routed --algorithm mld /data/belgium-latest.osrm

echo "OSRM draait op http://localhost:5000"
