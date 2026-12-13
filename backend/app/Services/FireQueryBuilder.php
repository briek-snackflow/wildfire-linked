<?php

namespace App\Services;

// Maakt van de filters op de kaart een SPARQL-query.
// De waarden zijn al gecontroleerd door FireCaseFilterRequest. Daardoor kan er nooit iets anders dan een
// jaartal, een datum, een getal of een gekende naam (bv. limburg) in de query terechtkomen.
class FireQueryBuilder
{
    public const PREFIXES = <<<'SPARQL'
        PREFIX wf:        <https://wildfire.example/def#>
        PREFIX gem:       <https://wildfire.example/gemeente/>
        PREFIX provincie: <https://wildfire.example/provincie/>
        PREFIX gewest:    <https://wildfire.example/gewest/>
        PREFIX oorzaak:   <https://wildfire.example/oorzaak/>
        PREFIX vegetatie: <https://wildfire.example/vegetatie/>
        PREFIX schema:    <https://schema.org/>
        PREFIX geo:       <http://www.opengis.net/ont/geosparql#>
        PREFIX dct:       <http://purl.org/dc/terms/>
        PREFIX skos:      <http://www.w3.org/2004/02/skos/core#>
        PREFIX owl:       <http://www.w3.org/2002/07/owl#>
        SPARQL;

    /**
     * @param  array{year?: int|string, from?: string, to?: string, region?: list<string>, province?: string, municipality?: string, cause?: string, vegetation?: string, min_area?: int|float|string, max_area?: int|float|string}  $filters
     */
    public function fires(array $filters): string
    {
        // De filters komen onderaan in de WHERE, telkens op een nieuwe regel.
        $extra = $this->filterLines($filters);

        return self::PREFIXES."\n\n".trim(<<<SPARQL
            SELECT ?code ?start ?end ?ha ?wkt ?gemeente WHERE {
              ?brand a wf:Wildfire ;
                     dct:identifier ?code ;
                     schema:startDate ?start ;
                     wf:areaHa ?ha ;
                     schema:location ?plaats ;
                     geo:hasGeometry/geo:asWKT ?wkt .
              ?plaats schema:name ?gemeente .
              OPTIONAL { ?brand schema:endDate ?end }{$extra}
            }
            ORDER BY DESC(?start)
            SPARQL)."\n";
    }

    /**
     * De nieuwste branden voor een RSS-feed, met de namen van de gemeente, de vegetatie en de oorzaak.
     * Dezelfde filters als op de kaart, bv. ['province' => 'limburg'] of ['vegetation' => 'heide'].
     *
     * @param  array{year?: int|string, from?: string, to?: string, region?: list<string>, province?: string, municipality?: string, cause?: string, vegetation?: string, min_area?: int|float|string, max_area?: int|float|string}  $filters
     */
    public function feed(array $filters, int $limit, ?string $code = null): string
    {
        $extra = $this->filterLines($filters);

        // Eén bepaalde brand, voor het bericht in de fediverse (zie ActivityPub\Documents).
        if ($code !== null) {
            $extra .= "\n  FILTER (?code = \"{$code}\")";
        }

        return self::PREFIXES."\n\n".<<<SPARQL
            SELECT ?code ?name ?start ?ha ?wkt ?gemeente ?vegetatie ?oorzaak WHERE {
              ?brand a wf:Wildfire ;
                     dct:identifier ?code ;
                     schema:name ?name ;
                     schema:startDate ?start ;
                     wf:areaHa ?ha ;
                     schema:location ?plaats ;
                     geo:hasGeometry/geo:asWKT ?wkt ;
                     wf:vegetation ?veg ;
                     wf:cause ?c .
              ?plaats schema:name ?gemeente .
              ?veg skos:prefLabel ?vegetatie .
              ?c skos:prefLabel ?oorzaak .
              FILTER (LANG(?vegetatie) = "nl" && LANG(?oorzaak) = "nl"){$extra}
            }
            ORDER BY DESC(?start)
            LIMIT {$limit}
            SPARQL;
    }

    // De hoogste code die al bestaat, bv. WF000200. De volgende brand krijgt WF000201.
    // De codes hebben altijd zes cijfers, dus sorteren als tekst geeft dezelfde volgorde als sorteren als getal.
    public function lastCode(): string
    {
        return self::PREFIXES."\n\n".<<<'SPARQL'
            SELECT ?code WHERE {
              ?brand a wf:Wildfire ;
                     dct:identifier ?code .
            }
            ORDER BY DESC(?code)
            LIMIT 1
            SPARQL;
    }

    /**
     * @param  array{year?: int|string, from?: string, to?: string, region?: list<string>, province?: string, municipality?: string, cause?: string, vegetation?: string, min_area?: int|float|string, max_area?: int|float|string}  $filters
     */
    private function filterLines(array $filters): string
    {
        $lines = [];

        if (isset($filters['year'])) {
            $lines[] = 'FILTER (YEAR(?start) = '.(int) $filters['year'].')';
        }

        // De datum staat vooraan in de tekst van ?start (2024-07-14T...). Zo vergelijk je op de
        // datum zoals ze in België was, zonder last van tijdzones.
        if (isset($filters['from'])) {
            $lines[] = "FILTER (SUBSTR(STR(?start), 1, 10) >= \"{$filters['from']}\")";
        }
        if (isset($filters['to'])) {
            $lines[] = "FILTER (SUBSTR(STR(?start), 1, 10) <= \"{$filters['to']}\")";
        }

        // Een gemeente ligt in een provincie en die in een gewest, of rechtstreeks in een gewest (Brussel).
        // containedInPlace+ volgt een of meer stappen, dus beide gevallen werken.
        if (! empty($filters['region'])) {
            $slugs = $this->regionSlugs($filters['region']);
            $lines[] = '?plaats schema:containedInPlace+ ?gewest .';
            $lines[] = 'VALUES ?gewest { '.implode(' ', array_map(fn (string $slug) => "gewest:{$slug}", $slugs)).' }';
        }

        if (isset($filters['province'])) {
            $lines[] = "?plaats schema:containedInPlace provincie:{$filters['province']} .";
        }

        if (isset($filters['municipality'])) {
            $lines[] = "FILTER (?plaats = gem:{$filters['municipality']})";
        }

        // skos:broader* volgt nul of meer stappen omhoog in de boom. Kies je "menselijk", dan tellen
        // sigaret en kampvuur dus ook mee.
        if (isset($filters['cause'])) {
            $lines[] = "?brand wf:cause/skos:broader* oorzaak:{$filters['cause']} .";
        }

        if (isset($filters['vegetation'])) {
            $lines[] = "?brand wf:vegetation vegetatie:{$filters['vegetation']} .";
        }

        if (isset($filters['min_area'])) {
            $lines[] = 'FILTER (?ha >= '.$this->number($filters['min_area']).')';
        }
        if (isset($filters['max_area'])) {
            $lines[] = 'FILTER (?ha <= '.$this->number($filters['max_area']).')';
        }

        return implode('', array_map(fn (string $line) => "\n  {$line}", $lines));
    }

    // Eén brand, met plaats, provincie en gewest.
    public function fire(string $code): string
    {
        return self::PREFIXES."\n\n".<<<SPARQL
            SELECT ?name ?start ?end ?ha ?wkt ?plaats ?gemeente ?wikidata ?provincie ?provincieNaam ?gewest ?vegetatie ?vegetatieNaam WHERE {
              ?brand dct:identifier "{$code}" ;
                     schema:name ?name ;
                     schema:startDate ?start ;
                     wf:areaHa ?ha ;
                     schema:location ?plaats ;
                     geo:hasGeometry/geo:asWKT ?wkt .
              OPTIONAL {
                ?brand wf:vegetation ?vegetatie .
                ?vegetatie skos:prefLabel ?vegetatieNaam .
                FILTER (LANG(?vegetatieNaam) = "nl")
              }
              OPTIONAL { ?plaats owl:sameAs ?wikidata }
              ?plaats schema:name ?gemeente ;
                      schema:containedInPlace+ ?regio .
              ?regio dct:identifier ?gewest .
              OPTIONAL {
                ?plaats schema:containedInPlace ?provincie .
                ?provincie schema:name ?provincieNaam .
                FILTER (STRSTARTS(STR(?provincie), STR(provincie:)))
              }
              OPTIONAL { ?brand schema:endDate ?end }
            }
            SPARQL;
    }

    // De webpagina's die naar één brand verwijzen, binnengekomen als Webmention (zie MentionStore).
    // De titel en de datum zijn er altijd. De rest (samenvatting, auteur, ...) enkel als de bron het
    // met microformats vertelde, daarom staat elk van die dingen in een eigen OPTIONAL.
    public function mentions(string $code): string
    {
        return self::PREFIXES."\n\n".<<<SPARQL
            SELECT ?bron ?titel ?datum ?fragment ?gepubliceerd ?permalink ?auteurNaam ?auteurUrl ?auteurFoto WHERE {
              ?brand dct:identifier "{$code}" .
              ?vermelding schema:mentions ?brand ;
                          schema:url ?bron ;
                          schema:name ?titel ;
                          schema:dateModified ?datum .
              OPTIONAL { ?vermelding schema:description ?fragment }
              OPTIONAL { ?vermelding schema:datePublished ?gepubliceerd }
              OPTIONAL { ?vermelding schema:sameAs ?permalink }
              OPTIONAL {
                ?vermelding schema:author ?auteur .
                ?auteur schema:name ?auteurNaam .
                OPTIONAL { ?auteur schema:url ?auteurUrl }
                OPTIONAL { ?auteur schema:image ?auteurFoto }
              }
            }
            ORDER BY DESC(?datum)
            SPARQL;
    }

    // De pagina's op andere sites die over één brand gaan (schema:subjectOf, zie FireTurtle).
    // Naar die pagina's stuurt de site zelf een Webmention (zie WebmentionSender).
    public function links(string $code): string
    {
        return self::PREFIXES."\n\n".<<<SPARQL
            SELECT ?link WHERE {
              ?brand dct:identifier "{$code}" ;
                     schema:subjectOf ?link .
            }
            ORDER BY ?link
            SPARQL;
    }

    /**
     * Alles over één brand als graaf, voor de brandpagina in Turtle of JSON-LD.
     * Een CONSTRUCT geeft triples terug in plaats van een tabel. Elk deel staat in een eigen UNION,
     * anders vermenigvuldigen de resultaten zich (elke eigenschap maal elke vermelding).
     */
    public function brand(string $code): string
    {
        return self::PREFIXES."\n\n".<<<SPARQL
            CONSTRUCT {
              ?brand ?p ?o .
              ?geometrie ?gp ?go .
              ?plaats schema:name ?plaatsNaam ;
                      owl:sameAs ?wikidata .
              ?vermelding ?vp ?vo .
              ?auteur ?ap ?ao .
            }
            WHERE {
              ?brand dct:identifier "{$code}" .
              {
                ?brand ?p ?o .
              } UNION {
                ?brand geo:hasGeometry ?geometrie .
                ?geometrie ?gp ?go .
              } UNION {
                ?brand schema:location ?plaats .
                ?plaats schema:name ?plaatsNaam .
                OPTIONAL { ?plaats owl:sameAs ?wikidata }
              } UNION {
                ?vermelding schema:mentions ?brand ;
                            ?vp ?vo .
              } UNION {
                ?vermelding schema:mentions ?brand ;
                            schema:author ?auteur .
                ?auteur ?ap ?ao .
              }
            }
            SPARQL;
    }

    // Alle brandweerposten met hun plaats (data/stations.ttl), voor OSRM.
    public function stations(): string
    {
        return self::PREFIXES."\n\n".<<<'SPARQL'
            SELECT ?post ?naam ?wkt WHERE {
              ?post a schema:FireStation ;
                    schema:name ?naam ;
                    geo:hasGeometry/geo:asWKT ?wkt .
            }
            ORDER BY ?naam
            SPARQL;
    }

    /**
     * Wat Wikidata weet over de gemeente van een brand, in één query over twee bronnen.
     *
     * Het eerste deel zoekt in de pod de gemeente en haar owl:sameAs. Het tweede deel (SERVICE) stuurt
     * Comunica naar de SPARQL-endpoint van Wikidata, met ?wikidata al ingevuld. Zo vraagt het enkel
     * naar die ene gemeente.
     *
     * Opgelet: binnen SERVICE moet het eerste patroon verplicht zijn en ?wikidata bevatten. Staat er
     * enkel OPTIONAL, dan stuurt Comunica de vraag zonder ?wikidata en krijgt het de inwoners van alle
     * plaatsen in Wikidata terug. Dat liep tijdens het testen tegen de geheugengrens van 1 GB.
     */
    public function wikidata(string $code): string
    {
        return self::PREFIXES."\n".<<<SPARQL
            PREFIX wdt:       <http://www.wikidata.org/prop/direct/>
            PREFIX rdfs:      <http://www.w3.org/2000/01/rdf-schema#>

            SELECT ?gemeente ?wikidata ?inwoners ?oppervlakte ?burgemeester ?website ?foto WHERE {
              ?brand dct:identifier "{$code}" ;
                     schema:location ?plaats .
              ?plaats schema:name ?gemeente ;
                      owl:sameAs ?wikidata .
              SERVICE <https://query.wikidata.org/sparql> {
                # P1082 = inwoners. Verplicht, zie de uitleg hierboven.
                ?wikidata wdt:P1082 ?inwoners .
                # P2046 = oppervlakte in km², P6 = burgemeester, P856 = website, P18 = foto.
                OPTIONAL { ?wikidata wdt:P2046 ?oppervlakte }
                OPTIONAL {
                  ?wikidata wdt:P6 ?hoofd .
                  ?hoofd rdfs:label ?burgemeester .
                  FILTER (LANG(?burgemeester) = "nl")
                }
                OPTIONAL { ?wikidata wdt:P856 ?website }
                OPTIONAL { ?wikidata wdt:P18 ?foto }
              }
            }
            LIMIT 1
            SPARQL;
    }

    /**
     * De graaf rond één brand, voor de tekening met p5: de brand, haar plaats tot aan het gewest, haar
     * oorzaak tot aan de bovenste oorzaak, haar vegetatie en de koppelingen naar Wikidata.
     * Elke lijn in de tekening is één triple uit dit resultaat.
     *
     * De paden met * (nul of meer stappen) gaan de boom op: van gemeente naar provincie naar gewest,
     * en van sigaret naar onvoorzichtigheid naar menselijk.
     */
    public function graph(string $code): string
    {
        return self::PREFIXES."\n\n".<<<SPARQL
            CONSTRUCT {
              ?brand a wf:Wildfire ;
                     schema:name ?naam ;
                     schema:location ?gemeente ;
                     wf:cause ?oorzaak ;
                     wf:vegetation ?vegetatie .
              ?plaats schema:name ?plaatsNaam ;
                      schema:containedInPlace ?hoger ;
                      owl:sameAs ?wikidata .
              ?begrip skos:prefLabel ?begripNaam ;
                      skos:broader ?breder .
            }
            WHERE {
              ?brand dct:identifier "{$code}" ;
                     schema:name ?naam ;
                     schema:location ?gemeente ;
                     wf:cause ?oorzaak .
              OPTIONAL { ?brand wf:vegetation ?vegetatie }
              {
                ?gemeente schema:containedInPlace* ?plaats .
                ?plaats schema:name ?plaatsNaam .
                OPTIONAL { ?plaats schema:containedInPlace ?hoger }
                OPTIONAL { ?plaats owl:sameAs ?wikidata }
              } UNION {
                ?oorzaak skos:broader* ?begrip .
                ?begrip skos:prefLabel ?begripNaam .
                FILTER (LANG(?begripNaam) = "nl")
                OPTIONAL { ?begrip skos:broader ?breder }
              } UNION {
                # Een UNION-blok wordt apart uitgerekend en pas daarna samengevoegd. ?vegetatie van
                # hierboven is hier nog niet gekend, daarom het pad vanaf ?brand opnieuw.
                ?brand wf:vegetation ?begrip .
                ?begrip skos:prefLabel ?begripNaam .
                FILTER (LANG(?begripNaam) = "nl")
              }
            }
            SPARQL;
    }

    // De oorzaak van één brand en de bredere oorzaak erboven, met hun labels in alle talen.
    // skos:broader? is nul of één stap: je krijgt de oorzaak zelf en haar ouder.
    public function fireCause(string $code): string
    {
        return self::PREFIXES."\n\n".<<<SPARQL
            SELECT ?oorzaak ?begrip ?label ?taal WHERE {
              ?brand dct:identifier "{$code}" ;
                     wf:cause ?oorzaak .
              ?oorzaak skos:broader? ?begrip .
              ?begrip skos:prefLabel ?label .
              BIND (LANG(?label) AS ?taal)
            }
            SPARQL;
    }

    public function provinces(): string
    {
        return self::PREFIXES."\n\n".<<<'SPARQL'
            SELECT ?provincie ?naam WHERE {
              ?provincie a schema:AdministrativeArea ;
                         schema:name ?naam .
              FILTER (STRSTARTS(STR(?provincie), STR(provincie:)))
            }
            ORDER BY ?naam
            SPARQL;
    }

    public function municipalities(): string
    {
        return self::PREFIXES."\n\n".<<<'SPARQL'
            SELECT ?gemeente ?naam ?provincie ?gewest WHERE {
              ?gemeente a schema:AdministrativeArea ;
                        schema:name ?naam ;
                        schema:containedInPlace+ ?regio .
              ?regio dct:identifier ?gewest .
              FILTER (STRSTARTS(STR(?gemeente), STR(gem:)))
              OPTIONAL {
                ?gemeente schema:containedInPlace ?provincie .
                FILTER (STRSTARTS(STR(?provincie), STR(provincie:)))
              }
            }
            ORDER BY ?naam
            SPARQL;
    }

    // Enkel de begrippen uit de lijst met oorzaken. Ook de vegetatie bestaat uit skos:Concepts.
    public function causes(): string
    {
        return self::PREFIXES."\n\n".<<<'SPARQL'
            SELECT ?oorzaak ?label ?breder WHERE {
              ?oorzaak a skos:Concept ;
                       skos:inScheme <https://wildfire.example/oorzaken> ;
                       skos:prefLabel ?label .
              FILTER (LANG(?label) = "nl")
              OPTIONAL { ?oorzaak skos:broader ?breder }
            }
            SPARQL;
    }

    public function vegetations(): string
    {
        return self::PREFIXES."\n\n".<<<'SPARQL'
            SELECT ?vegetatie ?label WHERE {
              ?vegetatie a skos:Concept ;
                         skos:inScheme <https://wildfire.example/vegetaties> ;
                         skos:prefLabel ?label .
              FILTER (LANG(?label) = "nl")
            }
            ORDER BY ?label
            SPARQL;
    }

    /**
     * De code van een gewest in de frontend (flanders) naar de naam in de URI (vlaanderen).
     *
     * @param  list<string>  $codes
     * @return list<string>
     */
    private function regionSlugs(array $codes): array
    {
        /** @var array<string, array{name: string, code: string}> $regions */
        $regions = config('wildfire.regions');

        return array_keys(array_filter(
            $regions,
            fn (array $region) => in_array($region['code'], $codes, true),
        ));
    }

    // Altijd met een punt en zonder e-notatie, bv. 2.5.
    private function number(int|float|string $value): string
    {
        return rtrim(rtrim(sprintf('%.2f', (float) $value), '0'), '.') ?: '0';
    }
}
