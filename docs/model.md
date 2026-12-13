# Het model: van tabellen naar triples

In het teamproject staat een brand verspreid over een rij tabellen in MySQL. Hier is een brand een
handvol triples in Turtle. Dit document legt uit hoe het ene op het andere past.

## De bestanden

| Bestand            | Wat staat erin                                   | Gemaakt door                  |
| ------------------ | ------------------------------------------------ | ----------------------------- |
| `data/vocab.ttl`   | de vier eigen termen                             | met de hand                   |
| `data/causes.ttl`  | de lijst met oorzaken (SKOS)                     | met de hand                   |
| `data/vegetation.ttl` | de lijst met vegetatie (SKOS)                 | met de hand                   |
| `data/places.ttl`  | gewesten, provincies en gemeenten                | `php artisan wildfire:generate` |
| `data/stations.ttl` | fictieve brandweerposten (`schema:FireStation`) | met de hand                   |
| `data/fires.ttl`   | 200 fictieve branden                             | `php artisan wildfire:generate` |
| `mentions.ttl` (enkel in de pod) | de Webmentions                     | `POST /api/webmention`        |
| `followers.ttl` (enkel in de pod) | de volgers in de fediverse        | `POST /ap/branden/inbox`      |

De gemeenten staan in `backend/config/wildfire.php`. De generator schrijft daaruit `places.ttl`,
zodat de branden en de plaatsen altijd bij elkaar passen. Met `--seed` krijg je altijd dezelfde
branden, dus een verschil in git betekent echt dat er iets veranderd is.

## Van kolom naar predicaat

| Teamproject (tabel.kolom)           | Hier                               | Vocabularium |
| ----------------------------------- | ---------------------------------- | ------------ |
| `cases.id`                          | de URI, bv. `brand:WF000042`       | eigen URI    |
| `cases.case_code`                   | `dct:identifier`                   | Dublin Core  |
| (geen kolom, wel getoond)           | `schema:name`                      | schema.org   |
| `cases.detected_at`                 | `schema:startDate`                 | schema.org   |
| `case_assessments.ended_at`         | `schema:endDate`                   | schema.org   |
| `cases.municipality_id`             | `schema:location`                  | schema.org   |
| `case_perimeters.area_ha`           | `wf:areaHa`                        | eigen term   |
| `case_assessments.cause_id`         | `wf:cause`                         | eigen term   |
| (geen kolom, wel een filter)        | `wf:vegetation`                    | eigen term   |
| `case_locations.exact_location`     | `geo:hasGeometry` + `geo:asWKT`    | GeoSPARQL    |
| `causes` (boom met `parent_id`)     | `skos:Concept` + `skos:broader`    | SKOS         |
| `causes.label_nl` tot `label_en`    | `skos:prefLabel` met `@nl`, `@en`, ... | SKOS     |
| `municipalities`, `provinces`       | `schema:AdministrativeArea`        | schema.org   |
| `municipalities.province_id`        | `schema:containedInPlace`          | schema.org   |
| `imports` (waar komt de data vandaan) | `prov:wasGeneratedBy`            | PROV         |

Wat opvalt: een koppeltabel of een vreemde sleutel heb je niet meer nodig. `schema:location gem:genk`
is tegelijk de kolom en de verwijzing.

## Eén brand, regel per regel

Dit is brand WF000042 zoals ze echt in `fires.ttl` staat.

```turtle
brand:WF000042 a wf:Wildfire, schema:Event, geo:Feature ;
    dct:identifier "WF000042" ;
    schema:name "Heidebrand Hechtel-Eksel"@nl ;
    schema:startDate "2021-04-04T18:35:00+02:00"^^xsd:dateTime ;
    schema:endDate "2021-04-04T23:35:00+02:00"^^xsd:dateTime ;
    schema:location gem:hechtel-eksel ;
    wf:areaHa 7.67 ;
    wf:cause oorzaak:onbekend ;
    wf:vegetation vegetatie:heide ;
    geo:hasGeometry geometrie:WF000042 ;
    prov:wasGeneratedBy <https://wildfire.example/run/seed-42> .

geometrie:WF000042 a geo:Geometry ;
    geo:asWKT "POINT(5.34369 51.12981)"^^geo:wktLiteral .
```

1. `brand:WF000042` is het onderwerp, de brand zelf. Het is een **URI**: met de prefix
   `brand:` erbij wordt dat `https://wildfire.example/brand/WF000042`. `a` is kort voor `rdf:type`.
   De brand is drie dingen tegelijk: een natuurbrand (eigen klasse), een gebeurtenis (schema.org) en
   iets met een vorm op de kaart (GeoSPARQL).
2. Elke regel daarna is een **triple**: onderwerp, predicaat, object. De `;` betekent: zelfde
   onderwerp, volgend predicaat. De `.` sluit de brand af.
3. `"WF000042"` is een **literal**, gewone tekst zonder taal.
4. `"Heidebrand Hechtel-Eksel"@nl` is tekst **met een taal**. Zo kan dezelfde naam later ook in het Frans.
5. `"2021-04-04T18:35:00+02:00"^^xsd:dateTime` is een literal **met een datatype**. Daardoor weet een
   SPARQL-engine zoals Comunica dat het een tijdstip is en kan hij sorteren, vergelijken en `YEAR()` gebruiken.
6. `schema:endDate` staat er niet bij elke brand. Bij 3 op 10 branden is het einde niet gekend. In
   SPARQL heb je dan `OPTIONAL` nodig (fase 3).
7. `gem:hechtel-eksel` is geen tekst maar een **verwijzing** naar een andere URI. In `places.ttl` staat wat
   Hechtel-Eksel is en in welke provincie het ligt.
8. `7.67` zonder aanhalingstekens is in Turtle meteen een `xsd:decimal`. Je hoeft `^^xsd:decimal`
   er niet bij te zetten.
9. `oorzaak:onbekend` verwijst naar een begrip in `causes.ttl`. Bij een andere brand staat
   bv. `oorzaak:sigaret`, en in `causes.ttl` staat dat sigaret onder onvoorzichtigheid valt, en dat
   onder menselijk.
10. `wf:vegetation vegetatie:heide` verwijst naar een begrip in `vegetation.ttl`. Dat werkt zoals de
    oorzaak, maar zonder boom: heide, bos, duinen en veen staan naast elkaar. Elke vegetatie heeft
    een eigen RSS-feed.
11. `geometrie:WF000042` is de vorm van de brand. Zo doet GeoSPARQL het: een Feature heeft een
    Geometry, en de Geometry heeft de WKT-tekst. Eerst was de geometrie een **blank node**
    (`[ ... ]`, een ding zonder eigen URI). Maar `wildfire:add` schrijft een nieuwe brand met een
    N3 Patch in de pod, en een patch mag geen blank nodes bevatten: de pod weet dan niet welk ding
    je bedoelt. Daarom krijgt elke geometrie nu een eigen URI.
12. `POINT(lengte breedte)` is WKT. Eerst de lengtegraad, dan de breedtegraad. Dat is omgekeerd
    van hoe je het in Google Maps leest.
13. `prov:wasGeneratedBy` zegt welke activiteit deze data maakte. Bovenaan `fires.ttl` staat die
    activiteit, met het commando en de seed. Een brand van `wildfire:add` krijgt een eigen
    activiteit, met het tijdstip waarop ze toegevoegd is.

## Gemeenten, provincies en gewesten

```turtle
gem:genk a schema:AdministrativeArea ;
    schema:name "Genk"@nl ;
    schema:containedInPlace provincie:limburg .

provincie:limburg a schema:AdministrativeArea ;
    schema:name "Limburg"@nl ;
    schema:containedInPlace gewest:vlaanderen .
```

`owl:sameAs wd:Q189692` zegt: onze `gem:genk` is hetzelfde ding als Genk in Wikidata. Zo kan een
programma alles wat Wikidata over Genk weet (inwoners, burgemeester, kaart) aan onze branden koppelen,
zonder dat wij het zelf moeten bijhouden. De id's staan in `backend/config/wildfire.php`.
De brandpagina doet dat echt: `queries/06-wikidata.rq` volgt de `owl:sameAs` en vraagt met `SERVICE`
de inwoners en de burgemeester aan Wikidata.

Een gemeente in Brussel heeft geen provincie. Daar wijst `schema:containedInPlace` rechtstreeks naar
`gewest:brussel`. In SPARQL kan je met `schema:containedInPlace+` (een of meer stappen) altijd het
gewest vinden, wat de tussenstap ook is.

## Vermeldingen (Webmention)

Linkt een andere site naar een brand, dan komt dat in `mentions.ttl`:

```turtle
<https://wildfire.example/vermelding/0cdcb06842a23122> a schema:WebPage ;
    schema:url <https://iemand.example/blog/heidebrand> ;
    schema:mentions brand:WF000042 ;
    schema:name "Rook boven de heide" ;
    schema:description "Ik zag gisteren rook boven de heide. Meer over de brand." ;
    schema:datePublished "2026-12-09T18:00:00+01:00"^^xsd:dateTime ;
    schema:dateModified "2026-12-10T09:57:29+01:00"^^xsd:dateTime ;
    schema:author <https://wildfire.example/vermelding/0cdcb06842a23122#auteur> .

<https://wildfire.example/vermelding/0cdcb06842a23122#auteur> a schema:Person ;
    schema:name "Jan Peeters" ;
    schema:url <https://example.org/jan> ;
    schema:image <https://example.org/jan.png> .
```

De beschrijving, de datum en de auteur komen uit de microformats van de bron (`h-entry` met een
`h-card`). Heeft de bron die niet, dan staan enkel de titel en de datum er. De auteur krijgt een eigen
URI met `#auteur`, want een N3 Patch mag geen blank nodes bevatten.

De URI van de vermelding is een hash van de bron en de brand. Stuurt dezelfde pagina opnieuw een
Webmention, dan krijgt ze dezelfde URI en wordt de oude aangepast. De titel heeft geen taal (`@nl`),
want we weten niet in welke taal de pagina van iemand anders is.

## Links naar andere sites

Met `wildfire:add --link=URL` linkt een brand naar een pagina op een andere site, bv. een artikel:

```turtle
brand:WF000201 schema:subjectOf <https://krant.example/artikel> .
```

`schema:subjectOf` betekent "deze pagina gaat over de brand". Naar die pagina stuurt de site zelf een
Webmention.

## Volgers (ActivityPub)

Volgt iemand `@branden@localhost:5180` vanuit Mastodon, dan komt dat in `followers.ttl`:

```turtle
<https://wildfire.example/volger/9c1d2e3f4a5b6c7d> a as:Follow ;
    as:actor <https://mastodon.social/users/iemand> ;
    as:object <http://localhost:5180/ap/branden> .
<https://mastodon.social/users/iemand> ldp:inbox <https://mastodon.social/users/iemand/inbox> .
```

`as:` is ActivityStreams, dezelfde woordenschat als de JSON van ActivityPub. Een Follow is dus
gewoon een triple met een type. `ldp:inbox` is wat ActivityPub in JSON `inbox` noemt. Ontvolgt
iemand, dan haalt een N3 Patch die triples weer weg.

## Keuzes

- **Leesbare URI's**: `gem:genk` en `oorzaak:sigaret` in plaats van nummers. Ze zijn makkelijker te
  lezen en uit te leggen. Met `owl:sameAs` naar Wikidata is de koppeling met de echte gemeente
  er toch.
- **wildfire.example**: het domein `example` bestaat nooit echt. Zo is het meteen duidelijk dat het
  fictieve data is.
- **Namen enkel in het Nederlands**: de app is Nederlandstalig. De oorzaken hebben wel vier talen,
  zoals in het teamproject.
- **Een punt, geen omtrek**: één WKT-punt per brand is genoeg om de kaart en de filters te tonen.
  Een omtrek als `POLYGON` past later in hetzelfde `geo:asWKT`, zonder het model te veranderen.

## Bewust weggelaten uit het teamproject

Status, beheerbrand, hulpverleningszone, kenmerken (ecosysteem en zo), schade, foto's, bronnen,
registratoren, de publieke zone en de exacte locatie apart van het ontstekingspunt. Die zijn
nuttig voor de echte app, maar voor linked data en SPARQL voegen ze niets nieuws toe. Elk ervan
zou wel in hetzelfde patroon passen: een predicaat erbij, liefst uit een bestaand vocabularium.
