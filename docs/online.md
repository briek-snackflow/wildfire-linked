# Online zetten

Wildfire Cases Linked draait online op https://wildfire.flow-works.be. Alles zit in één container op
het homelab (een LXC of VM met Docker), met `docker compose`. Er staat geen poort open: een Cloudflare
Tunnel (`cloudflared`) maakt zelf een uitgaande verbinding naar Cloudflare, en Cloudflare stuurt de
bezoekers langs die weg binnen. HTTPS doet Cloudflare.

```
bezoeker -> Cloudflare (HTTPS) -> cloudflared -> frontend (Caddy, :8080) -> backend (Apache, :8080)
                                                                          -> comunica (:3071) -> solid (:3070)
```

- **frontend**: Caddy met de gebouwde Vue-app. Doet wat Vite lokaal doet: `/api/*`, `/up`,
  `/feeds/*.xml`, `/.well-known/webfinger`, `/ap/*` en de data van een brand gaan naar de backend
  (zie `frontend/docker/Caddyfile`).
- **backend**: Laravel met Apache, zoals de productie-image van het teamproject, maar zonder MySQL en GDAL.
- **solid** en **comunica**: dezelfde als lokaal, maar zonder poort naar buiten. De pod laat iedereen
  schrijven, dus die mag nooit publiek zijn. Enkel de backend praat ermee, via het Docker-netwerk.
- **cloudflared**: de tunnel.

## Wat online anders is dan lokaal

| Wat | Lokaal | Online |
| --- | --- | --- |
| Adres van de site (`FRONTEND_URL`) | `http://localhost:5180` | `https://wildfire.flow-works.be` |
| ActivityPub-account | `@branden@localhost:5180` | `@branden@wildfire.flow-works.be` |
| Wie stuurt door naar de backend | Vite | Caddy |
| Poorten van pod en Comunica | 3070 en 3071 open | geen |

De pod zelf blijft denken dat hij `http://localhost:3070/` heet (`--baseUrl` van de Community Solid
Server, instelbaar met `POD_BASE_URL`). Dat is enkel zijn interne naam. De backend stuurt die naam mee
in de `Host`-header en Comunica gebruikt socat, net zoals lokaal.

De URI's in de data beginnen nog met `https://wildfire.example/`, ook online. Elke brand heeft wel een
echt adres (`https://wildfire.flow-works.be/brand/WF000042`) dat HTML, Turtle, JSON-LD of ActivityPub
geeft. De base instelbaar maken (zodat URI en adres hetzelfde zijn) is de volgende stap.

## Eenmalig: de tunnel aanmaken

1. In het dashboard van Cloudflare: **Zero Trust > Networks > Tunnels > Create a tunnel**, type
   Cloudflared, naam bv. `wildfire`.
2. Kopieer het token uit het installatiecommando (het lange stuk na `--token`). Dat is `TUNNEL_TOKEN`.
3. Bij **Public Hostname**: subdomein `wildfire`, domein `flow-works.be`, service `HTTP` met
   URL `frontend:8080`. Cloudflare maakt zelf het DNS-record aan.
4. Zet bij **Caching > Cache Rules** geen regel die alles bewaart. `/brand/*` geeft al
   `Cache-Control: no-store`, want Cloudflare negeert `Vary: Accept` en zou anders een browser Turtle
   geven of curl de HTML.

## Eenmalig: de server klaarzetten

Op de container op het homelab (met Docker en de compose-plugin):

```sh
git clone <repo> wildfire-linked
cd wildfire-linked
```

Maak `.env` naast `compose.prod.yml` (staat in `.gitignore`):

```sh
APP_KEY=base64:...
PUBLIC_URL=https://wildfire.flow-works.be
TUNNEL_TOKEN=eyJ...
```

- `APP_KEY`: maak er een met `docker run --rm php:8.4-cli php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;'`.
- `TUNNEL_TOKEN`: uit de stap hierboven.

## Eerste start

```sh
# 1. Alles bouwen en starten.
docker compose -f compose.prod.yml up -d --build

# 2. De Turtle-bestanden in de pod zetten.
docker compose -f compose.prod.yml run --rm load

# 3. De RSS-feeds schrijven (in het volume backend-storage).
docker compose -f compose.prod.yml exec backend php artisan wildfire:feeds
```

`load` is een kleine container met curl die `scripts/load.sh` draait. Ze heeft het profiel `tools`,
dus `up` start ze niet. `mentions.ttl` en `followers.ttl` maakt ze enkel
aan als ze nog niet bestaan. Opnieuw draaien wist dus geen vermeldingen of volgers.

Nieuwe data genereren is niet nodig: `data/fires.ttl` staat al in git (seed 42). Wil je toch andere
data, doe dat dan lokaal met `php artisan wildfire:generate` en push het. De backend heeft `data/`
online enkel om te lezen.

## Controleren

```sh
# De kaart
curl -sI https://wildfire.flow-works.be/ | head -1

# De API en het aantal branden
curl -s 'https://wildfire.flow-works.be/api/v1/fire-cases/geojson' | head -c 300

# Eén brand als Turtle
curl -s -H 'Accept: text/turtle' https://wildfire.flow-works.be/brand/WF000042 | head

# Een feed
curl -sI https://wildfire.flow-works.be/feeds/alle.xml

# Het account in de fediverse
curl -s 'https://wildfire.flow-works.be/.well-known/webfinger?resource=acct:branden@wildfire.flow-works.be'

# De pod mag NIET bereikbaar zijn: dit geeft de Vue-app (text/html), nooit Turtle
curl -s -o /dev/null -w '%{content_type}\n' https://wildfire.flow-works.be/wildfire/fires.ttl
```

Zoek dan in Mastodon naar `@branden@wildfire.flow-works.be`. Volgen werkt nu echt, want de server is
publiek bereikbaar. Hetzelfde voor Webmentions: webmention.rocks kan de brandpagina's nu wel bereiken.

## Bijwerken

```sh
git pull
docker compose -f compose.prod.yml up -d --build
docker compose -f compose.prod.yml exec backend php artisan wildfire:feeds
```

De pod (volume `pod`) en de feeds en sleutels (volume `backend-storage`) blijven staan. De sleutels van
ActivityPub mogen niet verloren gaan, anders kunnen volgers de handtekeningen niet meer controleren.

## Back-up

Alles wat niet in git staat, zit in twee volumes:

```sh
docker run --rm -v wildfire-linked_pod:/pod -v "$PWD":/backup alpine tar czf /backup/pod.tgz -C /pod .
docker run --rm -v wildfire-linked_backend-storage:/storage -v "$PWD":/backup alpine tar czf /backup/storage.tgz -C /storage .
```

## Logs

```sh
docker compose -f compose.prod.yml logs -f backend frontend
docker compose -f compose.prod.yml logs cloudflared | tail
```
