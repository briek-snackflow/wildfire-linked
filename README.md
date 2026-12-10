# Wildfire Cases Linked

Een kaart met fictieve natuurbranden. De data is linked data (Turtle) in een Solid pod. Comunica
stelt er SPARQL-vragen aan, en elke filter op de kaart wordt een SPARQL-query. Het plan staat in [PLAN.md](PLAN.md).

Vertrekpunt is de develop-branch van het teamproject WildFireViewer, zonder login, databank en deploy.

## Starten

```sh
docker compose up --build
```

- Kaart: http://localhost:5180
- API: http://localhost:8180/api/v1/fire-cases/geojson
- Solid pod: http://localhost:3070/wildfire/ (bv. http://localhost:3070/wildfire/fires.ttl)
- SPARQL via Comunica: http://localhost:3071/sparql

De kaart toont de branden pas nadat je de pod gevuld hebt (zie hieronder). Elke filter wordt een
SPARQL-query, en onder de filters kan je met "Toon SPARQL" zien welke.

## Data

De data staat als Turtle in `data/`. Uitleg over het model: [docs/model.md](docs/model.md).

```sh
docker compose exec backend php artisan wildfire:generate
```

Dat schrijft `data/places.ttl` en `data/fires.ttl` opnieuw (200 branden, seed 42).
`data/vocab.ttl`, `data/causes.ttl` en `data/vegetation.ttl` zijn met de hand geschreven.

## Pod en SPARQL

Na een nieuwe generatie, of bij de eerste start, zet je alles in de pod en schrijf je de RSS-feeds:

```sh
sh scripts/load.sh
docker compose exec backend php artisan wildfire:feeds
```

In `queries/` staan vijf voorbeeldquery's, elk met uitleg bovenaan:

| Query                   | Wat je leert                     |
| ----------------------- | -------------------------------- |
| `01-tellen.rq`          | SELECT en COUNT                  |
| `02-per-jaar.rq`        | GROUP BY, BIND en YEAR()         |
| `03-per-provincie.rq`   | een pad over twee stappen        |
| `04-groter-dan.rq`      | FILTER en OPTIONAL               |
| `05-per-oorzaak.rq`     | property path `skos:broader*`    |

```sh
sh scripts/query.sh queries/01-tellen.rq
```

Comunica draait in een eigen container. De pod aanvaardt enkel adressen die met
`http://localhost:3070/` beginnen, daarom stuurt socat in die container `localhost:3070` door naar
de pod (zie `comunica/start.sh`). Comunica heeft geen eigen opslag. Bij elke query leest het de zes bestanden uit de pod en zoekt
het daarin. Wat in de pod staat, is dus meteen wat je terugkrijgt.

Een eigen query proberen zonder bestand:

```sh
curl -H 'Accept: text/csv' --data-urlencode 'query=SELECT * WHERE { ?s ?p ?o } LIMIT 10' http://localhost:3071/sparql
```

## Brand toevoegen en RSS

```sh
docker compose exec backend php artisan wildfire:add genk --vegetation=heide --cause=kampvuur --area=2.5
```

Dat schrijft de brand met een N3 Patch in `fires.ttl` in de pod. Daarna volgt het event `FireAdded`,
en de listener `WriteFeeds` schrijft de feeds opnieuw waar de brand in hoort: alle branden, die van
de provincie en die van de vegetatie. Alle opties zie je met `php artisan wildfire:add --help`.

De feeds zijn gewone XML-bestanden in `backend/public/feeds/`. Een overzicht staat op
http://localhost:5180/feeds, bv. http://localhost:5180/feeds/provincie/limburg.xml.

Een feed wordt enkel opnieuw gemaakt als er iets verandert. Een feedlezer die elke paar minuten kijkt,
kost zo niets: geen PHP en geen SPARQL, enkel een bestand.

## Brandpagina's en linked data

Elke brand heeft één adres, bv. http://localhost:5180/brand/WF000042. Wat je krijgt, hangt af van
de Accept-header:

```sh
curl -H 'Accept: text/turtle' http://localhost:5180/brand/WF000042
curl -H 'Accept: application/ld+json' http://localhost:5180/brand/WF000042
```

Een browser vraagt HTML en krijgt de pagina. Gemeenten, provincies en gewesten zijn met
`owl:sameAs` gekoppeld aan Wikidata.

Onderaan de brandpagina staat de brand als graaf, getekend met p5.js. Elk bolletje is een URI,
elke lijn is één triple. Wijs een lijn aan en de triple verschijnt eronder. De data komt uit één
CONSTRUCT-query, die je op de pagina zelf kan openen:

```sh
curl http://localhost:8180/api/v1/fire-cases/42/graph
```

## Webmention

Linkt een andere site naar een brand, dan kan ze dat melden:

```sh
curl -X POST http://localhost:5180/api/webmention \
  --data-urlencode 'source=https://jouw.site/blog' \
  --data-urlencode 'target=http://localhost:5180/brand/WF000042'
```

De backend haalt de bron op en kijkt of de link er echt in staat. Klopt dat, dan komt de vermelding
in `mentions.ttl` in de pod en staat ze op de brandpagina. Interne adressen (127.0.0.1, 10.x,
192.168.x, de pod) worden nooit opgehaald.

Om te testen zonder eigen website kan je httpbin.org gebruiken als bron. Die geeft de HTML terug die
je in de URL zet:

```sh
HTML='<html><head><title>Testblog</title></head><body><a href="http://localhost:5180/brand/WF000042">brand</a></body></html>'
SRC="https://httpbin.org/base64/$(printf '%s' "$HTML" | base64 | tr -d '\n' | tr '+/' '-_')"
curl -X POST http://localhost:5180/api/webmention --data-urlencode "source=$SRC" --data-urlencode 'target=http://localhost:5180/brand/WF000042'
```

## Testen

```sh
cd backend && composer install && php artisan test
cd frontend && pnpm install && pnpm test:unit --run && pnpm lint
```
