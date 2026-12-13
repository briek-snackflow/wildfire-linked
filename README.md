# Wildfire Cases Linked

Een kaart met fictieve natuurbranden. De data is linked data (Turtle) in een Solid pod. Comunica
stelt er SPARQL-vragen aan, en elke filter op de kaart wordt een SPARQL-query. Het plan staat in [PLAN.md](PLAN.md).

Vertrekpunt is de develop-branch van het teamproject WildFireViewer, zonder login, databank en deploy.

**Online:** https://wildfire.flow-works.be (zie [docs/online.md](docs/online.md) voor hoe het daar draait)

Probeer zeker:
- een brand: https://wildfire.flow-works.be/brand/WF000042
- dezelfde brand als data: `curl -H "Accept: text/turtle" https://wildfire.flow-works.be/brand/WF000042`
- de feeds: https://wildfire.flow-works.be/feeds
- het account in de fediverse: zoek in Mastodon naar `@branden@wildfire.flow-works.be`

![De brandpagina met kaart, route, Wikidata en de graaf](docs/screenshots/brandpagina.png)

## Feedback op het projectvoorstel, en waar het staat

| Feedback | Waar |
| --- | --- |
| RSS is verplicht: meerdere feeds die vanzelf herschreven worden als er een brand bijkomt, zoals de regiofeeds van HLN | [Brand toevoegen en RSS](#brand-toevoegen-en-rss), pagina `/feeds` |
| Webmention is verplicht | [Webmention](#webmention), kaartje "Vermeldingen" op elke brandpagina |
| Een pod en een triplestore samen is dubbel | Geen triplestore meer: Comunica bevraagt de pod rechtstreeks ([Pod en SPARQL](#pod-en-sparql)) |
| Met p5 de knowledge graph tonen | "De brand als graaf" onderaan elke brandpagina ([Brandpagina's en linked data](#brandpaginas-en-linked-data)) |
| Login, anonimisatie, SHACL en Nostr mogen weg | Bewust niet gedaan, zie "Bewust niet gedaan" in [PLAN.md](PLAN.md) |
| ActivityPub en OSRM zijn nice to have | Allebei gedaan: [ActivityPub](#activitypub) en [OSRM](#osrm-de-snelste-brandweerpost) |
| Kvasir bekijken | [Waarom geen Kvasir](#waarom-geen-kvasir) |

### Het voorstel tegenover het resultaat

Per topic de doelen uit het projectvoorstel. ✔ is gedaan, ✘ is bewust niet gedaan (met de reden).

**Linked Data & SPARQL**

| Doel | Stand |
| --- | --- |
| 1. Vaste URI per brand, HTML, Turtle en JSON-LD | ✔ `/brand/WF000042`, zie [Brandpagina's](#brandpaginas-en-linked-data) |
| 2. schema.org, GeoSPARQL, Dublin Core | ✔ plus PROV en SKOS, zie [docs/model.md](docs/model.md) |
| 3. Elke gemeente met owl:sameAs aan Wikidata | ✔ |
| 4. Triplestore en publiek endpoint, 5 voorbeeldqueries | ✔ pod met Comunica in plaats van een triplestore (na de feedback), 6 queries |
| 5. Een query met SERVICE naar Wikidata | ✔ `queries/06-wikidata.rq` en het kaartje op de brandpagina |
| 6. SHACL | ✘ na de feedback: te experimenteel |

**Webmention**

| Doel | Stand |
| --- | --- |
| 1. Endpoint in Link-header en `<link>` | ✔ |
| 2. 202 Accepted, controle in een wachtrij | ✔ job `VerifyWebmention` (sync voor de demo) |
| 3. Titel, auteur en tekst uit h-entry en h-card | ✔ |
| 4. Aanpassen of verwijderen (410), met tests | ✔ |
| 5. Zelf Webmentions versturen | ✔ met tests, echt versturen vraagt een publiek adres |
| 6. 10 per minuut per IP, geen interne adressen | ✔ allebei getest |

**RSS**

| Doel | Stand |
| --- | --- |
| 1. Feed met alles, per provincie (met Brussel) en per gemeente | ✔ 45 feeds, ook per vegetatie |
| 2. Item met afgeronde plaats als georss:point | ✔ 2 cijfers na de komma |
| 3. Autodiscovery | ✔ `<link rel="alternate">` en `Link`-header |
| 4. ETag, Last-Modified en 304, met tests | ✔ |
| 5. WebSub | ✘ een feedlezer vraagt de feed zelf opnieuw op |
| 6. Eigen feed met de filters in het adres | ✔ formulier op `/feeds` |

**Solid (workshoptopic)**

| Doel | Stand |
| --- | --- |
| 1. Community Solid Server in Docker, met een script gevuld | ✔ `scripts/load.sh` |
| 2 tot 5. Login met WebID, toegangsrechten, notificaties | ✘ na de feedback: geen login nodig bij fictieve data |
| 6. Een beperking van Solid uittesten en opschrijven | ✔ [Beperkingen van Solid](#beperkingen-van-solid-die-ik-tegenkwam) |
| Extra | de pod is de enige opslag, schrijven met N3 Patch, Comunica bevraagt hem |

**OpenLayers en OSRM (nice to have)**

| Doel | Stand |
| --- | --- |
| 1. Eigen OSRM-server met een script | ✔ `scripts/osrm.sh` (standaard de publieke demoserver) |
| 2. Vervaagde zone voor gewone bezoekers | ✘ geen login, dus geen verschil |
| 3. Snelste brandweerpost met de table service, route op de kaart | ✔ |
| 5. Meerdere achtergrondkaarten | ✔ grijs, satelliet en OpenStreetMap |
| 4, 6. Laadtijd meten, schuifbalk per maand, bereikbaarheid in minuten | ✘ nice to have |

**ActivityPub (nice to have)**

| Doel | Stand |
| --- | --- |
| 1. Account vindbaar met WebFinger | ✔ één account `@branden` in plaats van één per provincie |
| 2. Follow, Undo en Accept | ✔ |
| 3. Create met een Note bij elke nieuwe brand | ✔ |
| 4. HTTP Signatures, 401 bij een foute handtekening | ✔ getest |
| 5, 6. Antwoorden als reactie, testen met twee programma's | ✘ vraagt een publiek adres |

**Nostr:** ✘ geschrapt na de feedback.

Een demo in vijf minuten:

1. `docker compose up --build`, dan `sh scripts/load.sh` en `docker compose exec backend php artisan wildfire:feeds`.
2. Op de kaart een filter kiezen en "Toon SPARQL" openen.
3. Een brand openen: de graaf, Wikidata (SERVICE) en de snelste brandweerpost (OSRM).
4. `curl -H 'Accept: text/turtle' http://localhost:5180/brand/WF000042` voor dezelfde brand als data.
5. `docker compose exec backend php artisan wildfire:add genk --vegetation=heide --cause=kampvuur --area=2.5` en zien dat de feeds op `/feeds` de nieuwe brand bovenaan hebben.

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
`data/vocab.ttl`, `data/causes.ttl`, `data/vegetation.ttl` en `data/stations.ttl` (de fictieve
brandweerposten) zijn met de hand geschreven.

## Pod en SPARQL

Na een nieuwe generatie, of bij de eerste start, zet je alles in de pod en schrijf je de RSS-feeds:

```sh
sh scripts/load.sh
docker compose exec backend php artisan wildfire:feeds
```

In `queries/` staan zes voorbeeldquery's, elk met uitleg bovenaan:

| Query                   | Wat je leert                     |
| ----------------------- | -------------------------------- |
| `01-tellen.rq`          | SELECT en COUNT                  |
| `02-per-jaar.rq`        | GROUP BY, BIND en YEAR()         |
| `03-per-provincie.rq`   | een pad over twee stappen        |
| `04-groter-dan.rq`      | FILTER en OPTIONAL               |
| `05-per-oorzaak.rq`     | property path `skos:broader*`    |
| `06-wikidata.rq`        | SERVICE: pod en Wikidata samen   |

```sh
sh scripts/query.sh queries/01-tellen.rq
```

Comunica draait in een eigen container. De pod aanvaardt enkel adressen die met
`http://localhost:3070/` beginnen, daarom stuurt socat in die container `localhost:3070` door naar
de pod (zie `comunica/start.sh`). Comunica heeft geen eigen opslag. Bij elke query leest het de bestanden uit de pod (zie `docker-compose.yml`) en zoekt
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
en de listener `WriteFeeds` schrijft de feeds opnieuw waar de brand in hoort: alle branden, die van de
gemeente, die van de provincie (of Brussel) en die van de vegetatie. Een tweede listener,
`AnnounceFire`, stuurt de brand naar de volgers in de fediverse (zie [ActivityPub](#activitypub)).
Alle opties zie je met `php artisan wildfire:add --help`.

Er zijn 45 feeds: één met alles, één per provincie, één voor Brussel, één per gemeente en één per
vegetatie. Brussel is een gewest zonder provincies, daarom staat die feed op `/feeds/gewest/brussel.xml`.
Een overzicht staat op http://localhost:5180/feeds, bv. http://localhost:5180/feeds/gemeente/genk.xml.

De feeds zijn XML-bestanden in `backend/storage/app/feeds/`. Een feed wordt enkel opnieuw gemaakt als er
iets verandert. `php artisan wildfire:feeds` schrijft ze allemaal, nodig na `scripts/load.sh`.

In elk item staat de titel, de datum, de gemeente, de geschatte oppervlakte, de link naar de brandpagina
en de plaats als `georss:point`. Die plaats is afgerond op 2 cijfers na de komma (ongeveer 1 km). De
exacte coördinaten staan nooit in een feed.

De backend stuurt bij elke feed een `ETag` en `Last-Modified` mee. Een feedlezer stuurt die de volgende
keer terug, en krijgt `304 Not Modified` zonder inhoud als er niets veranderd is:

```sh
curl -i http://localhost:5180/feeds/alle.xml
curl -i -H 'If-None-Match: "<de ETag van hierboven>"' http://localhost:5180/feeds/alle.xml
```

Een feedlezer vindt de feeds zelf (autodiscovery). Op elke pagina staat `<link rel="alternate">` naar de
feed met alle branden. Op een brandpagina komen daar de feeds van haar gemeente en haar provincie bij.
Wie de brand als Turtle of JSON-LD opvraagt, krijgt dezelfde feeds in de `Link`-header.

Je kan ook je eigen feed maken, zonder account. De filters staan in het adres:

```sh
curl 'http://localhost:5180/feeds/eigen.xml?province=limburg&vegetation=heide&min_area=1'
```

Mogelijke filters: `region`, `province`, `municipality`, `cause`, `vegetation`, `min_area` en `max_area`.
Een filter die niet bestaat geeft 422. Zo'n feed wordt gemaakt als je hem opvraagt en blijft 5 minuten
bewaard. Op http://localhost:5180/feeds staat een formulier dat het adres voor je bouwt.

WebSub is er niet: een feedlezer moet de feed zelf opnieuw opvragen.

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

Op dezelfde pagina staat wat Wikidata over de gemeente weet: inwoners, oppervlakte, burgemeester,
website en een foto. Dat komt uit één query met `SERVICE` (zie `queries/06-wikidata.rq`). De eerste
vraag duurt soms een halve minuut, daarom bewaart de backend het antwoord een dag.

```sh
curl http://localhost:8180/api/v1/fire-cases/42/wikidata
```

## Webmention

Linkt een andere site naar een brand, dan kan ze dat melden:

```sh
curl -i -X POST http://localhost:5180/api/webmention \
  --data-urlencode 'source=https://jouw.site/blog' \
  --data-urlencode 'target=http://localhost:5180/brand/WF000042'
```

Elke brandpagina zegt waar dat endpoint staat, in de HTTP-header `Link` en met een
`<link rel="webmention">` in de HTML.

Het antwoord is meteen `202 Accepted`. De backend kijkt eerst enkel na of source en target in orde
zijn en of de brand bestaat (anders `400` met de reden). De echte controle doet de job
`VerifyWebmention` in de wachtrij: de bron ophalen en kijken of de link er echt in staat. Klopt dat,
dan komt de vermelding in `mentions.ttl` in de pod en staat ze op de brandpagina. Interne adressen
(127.0.0.1, 10.x, 192.168.x, de pod) worden nooit opgehaald.

In de `Location`-header van het antwoord staat een adres waar je ziet wat ervan geworden is:

```sh
curl http://localhost:5180/api/webmention/d42e620ffc0fc6ee
# accepted: De vermelding staat op de brandpagina.
```

Standaard staat `QUEUE_CONNECTION=sync` in `backend/.env`. De job loopt dan meteen en je hebt geen
worker nodig. Met `QUEUE_CONNECTION=database` en `php artisan queue:work` loopt hij echt op de
achtergrond, de code blijft dezelfde.

Eén IP-adres mag 10 Webmentions per minuut sturen. De elfde krijgt `429 Too Many Requests`.

### Microformats

Staat er in de bron een `h-entry`, dan leest de backend daar de titel (`p-name`), een stukje tekst
(`p-summary` of `e-content`, hoogstens 280 tekens), de datum (`dt-published`) en de auteur
(`p-author h-card` met naam, adres en foto) uit. Zonder `h-entry` blijft het bij de `<title>` van de
pagina. Alles wordt als gewone tekst bewaard, nooit als HTML. De auteur heeft in de pod een eigen
URI (die van de vermelding met `#auteur` erachter), want een N3 Patch mag geen blank nodes bevatten.

Om te testen zonder eigen website kan je httpbin.org gebruiken als bron. Die geeft de HTML terug die
je in de URL zet:

```sh
HTML='<html><head><title>Testblog</title></head><body><article class="h-entry"><h1 class="p-name">Rook boven de heide</h1><a class="p-author h-card" href="https://example.org/jan"><img class="u-photo" src="https://httpbin.org/image/png" alt=""> Jan Peeters</a><time class="dt-published" datetime="2026-12-09T18:00:00+01:00">9 december</time><div class="e-content"><p>Ik zag gisteren rook boven de heide. Meer over <a href="http://localhost:5180/brand/WF000042">de brand</a>.</p></div></article></body></html>'
SRC="https://httpbin.org/base64/$(printf '%s' "$HTML" | base64 | tr -d '\n' | tr '+/' '-_')"
curl -i -X POST http://localhost:5180/api/webmention --data-urlencode "source=$SRC" --data-urlencode 'target=http://localhost:5180/brand/WF000042'
curl -s http://localhost:5180/api/v1/fire-cases/42 | python3 -m json.tool | grep -A 12 '"mentions"'
```

Stuur je dezelfde bron opnieuw, dan wordt de vermelding aangepast. Staat de link er niet meer in, of
geeft de bron `410 Gone`, dan verdwijnt ze.

### Webmentions versturen

Een brand kan zelf naar pagina's op andere sites linken, bv. een krantenartikel:

```sh
docker compose exec backend php artisan wildfire:add genk --vegetation=heide --link=https://krant.example/artikel
```

De link komt als `schema:subjectOf` bij de brand in `fires.ttl` en staat op de brandpagina onder
"Meer over deze brand". De listener `SendWebmentions` zoekt daarna het Webmention-endpoint van die
pagina (eerst in de HTTP-header `Link`, dan in een `<link>` of `<a>` met `rel="webmention"`) en
stuurt er een POST naartoe met de brandpagina als source. Lukt dat niet, dan staat het in
`backend/storage/logs/laravel.log` en gaat het toevoegen van de brand gewoon door.

Opnieuw sturen voor één brand, of enkel kijken welk endpoint gevonden wordt zonder iets te sturen:

```sh
docker compose exec backend php artisan wildfire:send-webmentions WF000201
docker compose exec backend php artisan wildfire:send-webmentions WF000201 --dry-run
```

De tests in `backend/tests/Feature/WebmentionSenderTest.php` doen de 23 discovery-tests van
webmention.rocks na.

Lokaal kan een site op het internet `localhost` niet bereiken. Echte vermeldingen van andere sites,
en een Webmention die echt aankomt op een andere site, vragen dus een publiek adres. Met een publiek
adres in `FRONTEND_URL` werkt het zonder codewijziging.

## ActivityPub

De branden hebben een account in de fediverse: `@branden@localhost:5180`. Wie dat volgt vanuit
Mastodon, krijgt elke nieuwe brand als bericht in zijn tijdlijn.

```sh
curl 'http://localhost:5180/.well-known/webfinger?resource=acct:branden@localhost:5180'
curl http://localhost:5180/ap/branden
curl http://localhost:5180/ap/branden/outbox
curl -H 'Accept: application/activity+json' http://localhost:5180/brand/WF000042
```

- WebFinger zet de naam om in het adres van het account (de actor).
- De actor geeft de inbox, de outbox en de publieke sleutel.
- De outbox heeft de laatste 20 branden als bericht (`Note`).
- Een brandpagina geeft de brand als `Note` aan wie `application/activity+json` vraagt. Zo vind
  je een brand in Mastodon door de link te plakken.

Volgen gaat met een `Follow` naar `/ap/branden/inbox`. Die moet getekend zijn met een HTTP Signature.
De backend haalt de publieke sleutel bij de actor op en controleert de handtekening, de datum en
de Digest van de body. Klopt het, dan komt de volger in `followers.ttl` in de pod en stuurt de
backend een getekende `Accept` terug. Bij `wildfire:add` krijgt elke volger een `Create` met de
nieuwe brand.

Het sleutelpaar maakt de backend zelf de eerste keer, in `backend/storage/app/private/activitypub`.
Dat staat niet in git.

Een server op het internet kan localhost niet bereiken. Echt volgen vanuit Mastodon lukt dus enkel
als de site een publiek adres heeft (en `FRONTEND_URL` dat adres is). De tests in
`backend/tests/Feature/ActivityPubTest.php` doen een Mastodon-server na, met een eigen sleutelpaar en
echte handtekeningen.

## OSRM: de snelste brandweerpost

Op elke brandpagina staat onder de kaart welke brandweerpost het snelst bij de brand is, met de
route op de kaart. De posten zijn fictief en staan in `data/stations.ttl` (`schema:FireStation`).

```sh
curl http://localhost:8180/api/v1/fire-cases/42/route
```

De backend vraagt eerst met de table-dienst van OSRM de rijtijd van elke post naar de brand, in één
vraag. Daarna haalt de route-dienst de weg van de snelste post op, als GeoJSON-lijn. Een route
verandert niet, dus de backend bewaart ze een week.

Standaard gebruikt de backend de publieke demoserver van OSRM (`router.project-osrm.org`). Die is
enkel voor licht gebruik, en dankzij de cache vraagt elke brand maar één keer. Een eigen server met
het wegennet van België zet je op met:

```sh
sh scripts/osrm.sh
```

Dat downloadt ongeveer 650 MB van Geofabrik en vraagt een paar GB geheugen. Zet daarna
`OSRM_URL=http://host.docker.internal:5000` in `backend/.env`.

## Beperkingen van Solid die ik tegenkwam

Dit heb ik zelf uitgetest met de Community Solid Server (versie 7) in dit project.

1. **Een pod kent maar één naam.** De server aanvaardt enkel verzoeken voor het adres waarmee hij
   gestart is (`http://localhost:3070/`). Een andere container die de pod aanspreekt als
   `http://solid:3070/` krijgt een fout, want de URI's in de pod beginnen met `localhost`. Daarom
   stuurt de backend `Host: localhost:3070` mee, en draait er socat in de Comunica-container. Een pod
   verhuizen naar een andere naam betekent dus ook al zijn URI's aanpassen.
2. **Geen blank nodes in een N3 Patch.** Een patch met `[ ... ]` of `_:x` weigert de pod. Een
   geometrie of een volger moet daarom een eigen URI krijgen (`geometrie:WF000042`), ook als ze
   buiten de brand nooit gebruikt wordt.
3. **Een patch met solid:where moet precies één keer passen.** Past het patroon twee keer, dan
   weigert de pod de hele patch (409). Een vermelding aanpassen gebeurt daarom in twee stappen: eerst
   kijken wat er staat, dan een patch die precies die triples vervangt.
4. **Een pod kan zelf geen SPARQL.** Het Solid-protocol kent enkel lezen en schrijven van bestanden.
   Comunica moet bij elke query de bestanden ophalen en zelf doorzoeken. Met 200 branden gaat dat in
   minder dan een seconde, met honderdduizenden branden niet meer. Daar is een laag zoals Kvasir
   voor bedoeld.
5. **Geen echte transacties over bestanden heen.** Een brand toevoegen raakt `fires.ttl`, maar een
   volger of een vermelding staat in een ander bestand. Mislukt de tweede schrijfactie, dan wordt de
   eerste niet teruggedraaid. In dit project is dat geen probleem, want elk bestand staat los.

## Waarom geen Kvasir

Kvasir is een platform van IDLab (UGent en imec) bovenop het idee van Solid. Waar een pod vooral
bestanden bewaart die je met HTTP leest en schrijft, biedt Kvasir een hele laag erbovenop: je kan
de data van een pod met query's bevragen, een publiek deel van een pod apart aanbieden (een slice),
alle wijzigingen als stroom volgen, en pods beheren via een eigen API. Gebruikers en rechten lopen
via Keycloak (aanmelden) en OpenFGA (wie wat mag lezen). Het is open source, onder Apache 2.0.

Voor dit project is dat te zwaar:

- **Wat ik nodig heb, kan een pod met Comunica al.** De data is publiek en fictief. Comunica leest
  de Turtle-bestanden uit de pod en beantwoordt elke SPARQL-query in minder dan een seconde. Een
  extra query-laag voegt hier niets toe.
- **Rechten zijn hier niet nodig.** Het sterkste punt van Kvasir is wie welk deel van de data mag
  zien. Na de feedback waren login en anonimisatie niet nodig bij fictieve data, dus Keycloak en OpenFGA
  zouden enkel extra onderdelen zijn om te draaien en uit te leggen.
- **Het draait niet zomaar lokaal.** Kvasir bestaat uit een reeks diensten (de server zelf,
  Keycloak, OpenFGA en een opslag). Vanaf de broncode bouwen vraagt een recente Java-versie. Dat is
  veel tegenover één Community Solid Server en één Comunica-container.
- **Ik moet alles zelf kunnen uitleggen.** Met een pod, Turtle-bestanden en SPARQL zie je elke stap.
  Bij Kvasir zit een groot deel achter een API die ik niet zelf gebouwd heb.

Voor een echte toepassing met gevoelige data (zoals de exacte locaties uit het teamproject) zou
Kvasir wel interessant zijn: rechten per deel van de data en een stroom van wijzigingen zijn daar
precies wat je nodig hebt.

## Testen

```sh
cd backend && composer install && php artisan test
cd frontend && pnpm install && pnpm test:unit --run && pnpm lint
```
