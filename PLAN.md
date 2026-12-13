# Bouwplan Wildfire Cases Linked (herstart)

## Kernidee
De kaart en het filterpaneel uit het teamproject blijven. De data staat als Turtle in een Solid pod in plaats van in MySQL. Comunica stelt SPARQL-vragen aan die pod. Alles wat je op de kaart filtert, is een SPARQL-query die je kan tonen en uitleggen.

## Architectuur (5 blokken)
```
[1 Generator] -> [2 Turtle-bestanden] -> [3 Solid pod (Community Solid Server)]
                                                 ^ leest de bestanden
                                          [Comunica, SPARQL-endpoint]
                                                 ^ SPARQL
[5 Vue + OpenLayers kaart] -> REST/GeoJSON -> [4 Laravel, dunne laag]
```
1. Generator: een artisan-commando dat fictieve branden maakt.
2. Turtle-bestanden: de startdata, leesbaar in een teksteditor.
3. Solid pod: de enige plek waar de data staat. Een nieuwe brand komt erbij met een PATCH.
4. Laravel: zet filters om naar SPARQL, stuurt die naar Comunica en geeft GeoJSON, Turtle en RSS terug. Geen databank.
5. Frontend: bijna ongewijzigd, want het GeoJSON-formaat blijft hetzelfde.

**Waarom geen triplestore meer.** Na de feedback was een pod en een triplestore samen dubbel. Getest op 24/11: Comunica op een Community Solid Server geeft voor de 5 query's uit `queries/` exact dezelfde resultaten als Oxigraph, elke query in minder dan een seconde. Een brand toevoegen met een N3 Patch op `fires.ttl` is meteen zichtbaar in de volgende query. Oxigraph valt daarom weg in fase 4.

**Kvasir:** je leest het na en schrijft in de README een halve pagina over wat het is en waarom het hier te zwaar is.

## Hergebruikte ontologieën
| Wat | Vocabularium |
|---|---|
| Brand als gebeurtenis, datum, gemeente, naam | schema.org |
| Punt of omtrek als WKT | GeoSPARQL |
| Code, bron, licentie | Dublin Core (dcterms) |
| Wie of wat de data maakte | PROV |
| Lijst van oorzaken met ouder en 4 talen | SKOS |
| Lijst van vegetaties (heide, bos, duin, veen) | SKOS |
| Gemeente gekoppeld aan Wikidata | owl:sameAs |

Eigen termen, hoogstens vier: `wf:Wildfire`, `wf:areaHa`, `wf:cause` en `wf:vegetation`. SOSA niet, want er zijn geen sensormetingen.

## Fasen

### Fase 1: schone kopie
- **Doel:** een eigen repo die start zonder login en zonder teamdingen.
- **Bouwen:** nieuwe map met `git init` (zonder teamgeschiedenis). Kopieer `frontend/`, `backend/` en `docker-compose.yml` uit develop.
- **Schrappen:** `ansible/`, `deploy/`, `ci/`, `.gitlab-ci.yml`, `.gitlab/`, `.trivyignore`. Login en rollen: `AuthController.php`, `EnsureUserHasRole.php`, `config/jwt.php`, pakket `jwt-auth`, `LoginForm.vue`, `stores/auth.ts`, `constants/roles.ts`, `LogoutPage.vue`. Meldingen, dashboard, PoC-upload, weer en foto's (Submission, Dashboard, Poc, FireWeather, FirePhotos, FireEdit). Heel `backend/database/`, alle models, `mysql` en `phpmyadmin` uit compose, partnerlogo's.
- **Behouden:** `TheMap.vue`, `MapFilterPanel.vue`, `FireDetailPage.vue`, `helpers/map/`, `lib/fireCases.ts`, `stores/fireFilters.ts`, atoms, molecules, styles. Backend: `routes/api.php` (geojson, detail, lookups), `FireCaseController.php`, `FireCaseFilterRequest.php`.
- **Leren:** welke delen echt nodig zijn om een kaart te tonen.
- **Klaar als:** `docker compose up` toont een lege kaart en `grep -ri jwt` vindt niets.

### Fase 2: model en fictieve data
- **Doel:** één brand volledig in Turtle kunnen schrijven en uitleggen.
- **Bouwen:** `docs/model.md` (oude kolom, predicaat, vocabularium), `data/vocab.ttl`, `data/places.ttl`, `app/Console/Commands/GenerateFires.php` dat `data/fires.ttl` schrijft met ongeveer 200 branden.
- **Leren:** triple, URI, prefix, literal met datatype, blank node.
- **Klaar als:** je elke regel van het voorbeeld hieronder kan uitleggen zonder spieken.

### Fase 3: triplestore en SPARQL
- **Doel:** de data staat in Oxigraph en je kan er vragen aan stellen.
- **Bouwen:** service `oxigraph` in `docker-compose.yml`, `scripts/load.sh`, map `queries/` met 5 `.rq`-bestanden (tellen, per jaar, per provincie, groter dan x ha, per oorzaak).
- **Leren:** SELECT, FILTER, OPTIONAL, GROUP BY, property paths.
- **Klaar als:** `curl` met een telquery 200 teruggeeft.
- **Achteraf:** Oxigraph is in fase 4 vervangen door de pod en Comunica. De query's zijn gebleven.

### Fase 4: van triplestore naar pod
- **Doel:** de data staat in een Solid pod en Comunica beantwoordt de SPARQL-vragen.
- **Bouwen:** in `docker-compose.yml` komt `solid` (Community Solid Server, config `file-root.json`, map als volume) en `comunica` (`comunica-sparql-http` over de bestanden in de pod, met `-i` zodat een nieuwe brand meteen meetelt). `oxigraph` gaat eruit. `scripts/load.sh` zet de Turtle-bestanden met PUT in de pod. `scripts/query.sh` praat met Comunica.
- **Leren:** wat een pod is (gewone bestanden achter HTTP), waarom Comunica geen eigen opslag nodig heeft, het verschil tussen PUT en PATCH.
- **Klaar als:** de 5 query's dezelfde resultaten geven als in fase 3, zonder Oxigraph.

### Fase 5: kaart op SPARQL
- **Doel:** het filterpaneel stuurt een SPARQL-query aan in plaats van SQL.
- **Bouwen:** `app/Services/SparqlClient.php`, `app/Services/FireQueryBuilder.php`. `FireCaseController::geojson` geeft hetzelfde GeoJSON terug plus de gebruikte query. Blok "Toon SPARQL" in `MapFilterPanel.vue`. Filters: jaar, van, tot, gewest, provincie, gemeente, oppervlakte, oorzaak (vegetatie komt in fase 6, als die in de data zit). Oude filtervelden (QA, foto's, hulpverleningszone, kenmerken, status) gaan weg.
- **Leren:** WKT naar GeoJSON, en waarom je invoer valideert voor je ze in een query plakt (SPARQL-injectie).
- **Klaar als:** een filter aanpassen de getoonde query en de kaart verandert.
- **Achteraf:** de detailpagina krijgt hetzelfde JSON-formaat als in het teamproject, met lege velden voor wat niet in de data zit (zone, schade, kenmerken). In fase 7 wordt ze een echte brandpagina en gaan die velden weg.

### Fase 6: brand toevoegen en RSS-feeds
- **Doel:** als er een brand bijkomt, worden alle betrokken feeds automatisch opnieuw geschreven, zoals de feeds van HLN per regio.
- **Bouwen:** `wf:vegetation` met `data/vegetation.ttl` (SKOS) en de generator vult het in. `php artisan wildfire:add` (en later eventueel een formulier) schrijft de brand met een N3 Patch in de pod. Daarna volgt een event `FireAdded`, en een listener schrijft de feeds opnieuw met een SPARQL-query per feed: `public/feeds/alle.xml`, `public/feeds/provincie/{slug}.xml` en `public/feeds/vegetatie/{slug}.xml`. Een overzichtspagina `/feeds` en `<link rel="alternate">` in de HTML.
- **Leren:** RSS 2.0, waarom statische feedbestanden goedkoper zijn dan ze bij elke vraag te maken, events en listeners in Laravel.
- **Klaar als:** na `wildfire:add` in Limburg de feeds `alle`, `provincie/limburg` en die van de vegetatie de nieuwe brand bovenaan hebben, en een feed door de W3C-validator komt.
- **Achteraf:** een N3 Patch mag geen blank nodes bevatten. Daarom heeft de geometrie van elke brand nu een eigen URI (`geometrie:WF000042`), ook bij de gegenereerde branden. De listener schrijft enkel de feeds waar de nieuwe brand in hoort, de andere blijven staan. `php artisan wildfire:feeds` schrijft ze allemaal, nodig na `scripts/load.sh`. De W3C-validator vond de feed geldig.

### Fase 7: brandpagina's en Webmention
- **Doel:** andere sites en programma's kunnen je branden lezen en ernaar verwijzen.
- **Bouwen:** route `/brand/{code}` met content negotiation (HTML of Turtle, JSON-LD als het lukt) en `owl:sameAs` naar Wikidata in `places.ttl`. Webmention ontvangen: elke brandpagina meldt een endpoint met `<link rel="webmention">`. Het endpoint controleert `source` en `target`, haalt de bron op (met timeout, enkel http en https, geen interne adressen) en kijkt of die echt naar de brand linkt. Een geldige vermelding komt als triples in `mentions.ttl` in de pod en verschijnt op de brandpagina.
- **Leren:** Accept-header, dereferenceerbare URI's, het Webmention-protocol, waarom je een URL van buitenaf niet zomaar ophaalt (SSRF).
- **Klaar als:** `curl -H "Accept: text/turtle"` Turtle geeft, een browser HTML krijgt, en een test-Webmention (bv. via webmention.rocks of een eigen testpagina) op de brandpagina verschijnt.
- **Achteraf:** de brandpagina staat op `/brand/WF000042` in de frontend. Vite stuurt een browser naar de Vue-pagina en al de rest naar `BrandController`, die met een CONSTRUCT-query Turtle, JSON-LD of N-Triples geeft. Wie `*/*` vraagt (curl), krijgt Turtle. Zo is er geen redirect-lus. De Wikidata-id's zijn opgezocht met de SPARQL-endpoint van Wikidata (Wachtebeke en Bouillon via hun NIS-code). Een vermelding is een `schema:WebPage` met `schema:mentions`. Komt dezelfde bron terug, dan past een N3 Patch met `solid:where` de titel aan, en linkt ze niet meer, dan gaat ze weg. Voor de test-Webmention diende een pagina op httpbin.org als bron, want webmention.rocks kan `localhost` niet bereiken. De detailpagina toont enkel nog wat in de data zit.

### Fase 8: de graaf tonen met p5
- **Doel:** zien dat je data een graaf is.
- **Bouwen:** op de brandpagina een p5.js-tekening met de brand in het midden en lijnen naar gemeente, provincie, gewest, oorzaak, bredere oorzaak en vegetatie. De data komt uit één SPARQL-query (CONSTRUCT rond de brand).
- **Leren:** CONSTRUCT tegenover SELECT, knopen en lijnen uit triples halen.
- **Klaar als:** je bij elke brand de graaf ziet en kan aanwijzen welke triple bij welke lijn hoort.
- **Achteraf:** `GET /api/v1/fire-cases/{id}/graph` vraagt de CONSTRUCT als JSON-LD aan Comunica en geeft ze samen met de query door. De frontend maakt er weer triples van (`lib/graph.ts`): een triple met een URI als object wordt een lijn, een triple met tekst wordt de naam bij een bolletje. De schikking is vast: de brand in het midden, wat eraan hangt op een cirkel errond, en elke volgende stap een cirkel verder. Zo lees je een pad van binnen naar buiten. Wijs je een lijn aan, dan verschijnt de triple eronder. Een lijst met alle triples staat er ook, voor wie geen muis gebruikt. Daar kies je een triple en licht de lijn op. Een UNION-blok in SPARQL wordt apart uitgerekend, dus een variabele van buiten het blok is erin nog niet gekend. Daarom vraagt het blok voor de vegetatie het pad vanaf de brand opnieuw. Tijdens het bouwen crashte de pod twee keer (een fout in CSS zelf). Comunica deelde het netwerk van de pod en bleef daarna onbereikbaar. Nu heeft Comunica een eigen container, en socat stuurt `localhost:3070` daar door naar de pod. Beide herstarten vanzelf. De Webmention-ontvanger stopt nu ook een download die te groot wordt, en wacht niet tot alles binnen is.

### Fase 9: nice to have (alleen als 1 tot 8 af zijn)
In deze volgorde: één query met `SERVICE` naar Wikidata, ActivityPub, OSRM. Elk stuk staat los.

- **SERVICE naar Wikidata (af):** op de brandpagina een kaartje met wat Wikidata over de gemeente weet (inwoners, oppervlakte, burgemeester, website, foto), uit één query: de pod geeft de gemeente en haar `owl:sameAs`, `SERVICE <https://query.wikidata.org/sparql>` geeft de rest. Ook als `queries/06-wikidata.rq`. Geleerd: het eerste patroon in `SERVICE` moet verplicht zijn en `?wikidata` bevatten. Met enkel `OPTIONAL` erin stuurde Comunica de vraag zonder ingevulde `?wikidata` naar Wikidata, en liep de container tegen zijn grens van 1 GB (die grens beschermde de rest van de computer). Rechtstreeks antwoordt Wikidata in minder dan een seconde, via Comunica duurt het soms een halve minuut, omdat Comunica eerst een telquery stuurt die bij Wikidata op een time-out loopt. Daarom bewaart de backend het antwoord een dag, en laadt het kaartje los van de rest van de pagina.
- **ActivityPub (af):** de branden als account `@branden@localhost:5180`. WebFinger, een actor met publieke sleutel, een outbox met de laatste 20 branden als `Note`, en een inbox die `Follow` en `Undo` aanvaardt. Elk bericht in de inbox moet een geldige HTTP Signature hebben (sleutel opgehaald via de `SafeFetcher`, datum hoogstens een uur oud, Digest van de body). De sleutel moet bij de actor horen: het `id` van het opgehaalde document is het opgehaalde adres en `publicKey.owner` is diezelfde actor. Anders kan iemand op zijn eigen server een document zetten met het `id` van een ander, en in diens naam volgen. Volgers staan als `as:Follow` in `followers.ttl` in de pod. Een listener `AnnounceFire` op `FireAdded` stuurt elke volger een getekende `Create`. De brandpagina geeft de brand als `Note` aan wie `application/activity+json` vraagt, zo blijft het één adres per brand. Een adres van buitenaf komt tussen `<...>` in Turtle, daarom weigert de opslag tekens als `>` en spaties (anders kan iemand eigen triples in de pod zetten). Echt volgen vanuit Mastodon vraagt een publiek adres. De tests doen een Mastodon-server na met echte handtekeningen.
- **OSRM (af):** fictieve brandweerposten in `data/stations.ttl` (`schema:FireStation`, met een GeoSPARQL-punt). `GET /api/v1/fire-cases/{id}/route` vraagt met de table-dienst de rijtijd van alle posten naar de brand in één vraag, en daarna de route van de snelste. De brandpagina toont de route op de kaart en de drie snelste posten. Standaard de publieke demoserver van OSRM met een cache van een week. `scripts/osrm.sh` zet een eigen server op met het wegennet van België (niet gedraaid: 650 MB en een paar GB geheugen).

Ook afgewerkt: een eigen logo in plaats van dat van het teamproject, en in de README een halve pagina over Kvasir en een overzicht van de feedback op het voorstel.

## Voorbeeld: één fictieve brand

(Schets uit het plan. De echte versie, met leesbare URI's zoals `gem:genk` en `oorzaak:sigaret`, staat in `docs/model.md`.)
```turtle
@prefix wf:     <https://wildfire.example/def#> .
@prefix brand:  <https://wildfire.example/brand/> .
@prefix gem:    <https://wildfire.example/gemeente/> .
@prefix schema: <https://schema.org/> .
@prefix geo:    <http://www.opengis.net/ont/geosparql#> .
@prefix dct:    <http://purl.org/dc/terms/> .
@prefix prov:   <http://www.w3.org/ns/prov#> .
@prefix xsd:    <http://www.w3.org/2001/XMLSchema#> .

brand:WF000042 a wf:Wildfire, schema:Event, geo:Feature ;
  dct:identifier "WF000042" ;
  schema:name "Fictieve heidebrand"@nl ;
  schema:startDate "2025-07-14T15:20:00+02:00"^^xsd:dateTime ;
  schema:location gem:71016 ;
  wf:areaHa 3.5 ;
  wf:cause <https://wildfire.example/oorzaak/12> ;
  geo:hasGeometry <https://wildfire.example/geometrie/WF000042> ;
  prov:wasGeneratedBy <https://wildfire.example/run/2026-11-24> .

<https://wildfire.example/geometrie/WF000042> a geo:Geometry ;
  geo:asWKT "POINT(5.50 50.96)"^^geo:wktLiteral .

gem:71016 a schema:AdministrativeArea ;
  schema:name "Genk"@nl ;
  schema:containedInPlace <https://wildfire.example/provincie/limburg> .
```

## Voorbeeldquery: branden groter dan 1 ha in Limburg in 2025
```sparql
PREFIX schema: <https://schema.org/>
PREFIX wf:  <https://wildfire.example/def#>
PREFIX geo: <http://www.opengis.net/ont/geosparql#>

SELECT ?brand ?gemeente ?start ?ha ?wkt WHERE {
  ?brand a wf:Wildfire ;
         schema:startDate ?start ;
         schema:location ?plaats ;
         wf:areaHa ?ha ;
         geo:hasGeometry/geo:asWKT ?wkt .
  ?plaats schema:name ?gemeente ;
          schema:containedInPlace/schema:name "Limburg"@nl .
  FILTER (?ha >= 1.0 && YEAR(?start) = 2025)
}
ORDER BY DESC(?ha)
```

## Afwerking volgens het projectvoorstel (11/12)
Na de feedback heb ik de doelen uit het voorstel voor de verplichte topics opnieuw nagelopen.

- **RSS:** 45 feeds (alles, 10 provincies, Brussel, 29 gemeenten, 4 vegetaties), afgeronde plaats als `georss:point`, `ETag` en `Last-Modified` met 304, autodiscovery op elke pagina en in de `Link`-header van een brand, en een eigen feed met de filters in het adres (`/feeds/eigen.xml`). De feeds staan nu in `backend/storage/app/feeds` en Laravel serveert ze, anders kan hij geen 304 geven.
- **Webmention:** 202 met de controle in een job, een statusadres, microformats (`h-entry` en `h-card`), een test voor de limiet van 10 per minuut, en zelf versturen met `wildfire:add --link` (de 23 discovery-tests van webmention.rocks als tests).
- **Solid:** een sectie in de README met de beperkingen die ik tegenkwam.
- **Ook:** een MIT-licentie, en de tests schrijven de echte feeds niet meer over.

## Bewust niet gedaan
| Wat | Reden |
|---|---|
| Login, rollen, anonimisatie, vervaagde zones | Na de feedback: niet nodig bij fictieve data. |
| SHACL | Na de feedback: gaat te ver en is nog experimenteel. |
| Nostr | Na de feedback geschrapt. |
| Kvasir als server | Een heel platform bovenop wat een pod en Comunica al doen. |
| Triplestore naast de pod | Na de feedback: dubbel. Comunica bevraagt de pod rechtstreeks. |
| Solid OIDC, ACP, notificaties | Hangt vast aan authenticatie, en die valt weg. De pod is publiek leesbaar. |
| MySQL | Dubbel werk, haalt de focus weg van linked data. |
| Echte wachtrij met een worker | De controle zit in de job `VerifyWebmention` en het antwoord is 202, maar `QUEUE_CONNECTION=sync` laat de job meteen lopen. Zo is er geen worker nodig voor de demo. |
| WebSub | De feeds zelf volstaan. |
| Geofilters in SPARQL | Filteren op gemeente en provincie volstaat. |
| ActivityPub en OSRM in de kern | Na de feedback: nice to have. |
