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

Comunica heeft geen eigen opslag. Bij elke query leest het de vijf bestanden uit de pod en zoekt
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

## Testen

```sh
cd backend && composer install && php artisan test
cd frontend && pnpm install && pnpm test:unit --run && pnpm lint
```
