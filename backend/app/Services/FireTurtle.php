<?php

namespace App\Services;

use DateTimeImmutable;

// Schrijft een brand als Turtle. De generator (wildfire:generate) en wildfire:add gebruiken allebei
// deze klasse, zo ziet een toegevoegde brand er precies hetzelfde uit als een gegenereerde.
class FireTurtle
{
    // De prefixen bovenaan een bestand of een patch. Zo schrijf je schema:name in plaats van de volledige URI.
    public const PREFIXES = [
        'wf' => 'https://wildfire.example/def#',
        'brand' => 'https://wildfire.example/brand/',
        'geometrie' => 'https://wildfire.example/geometrie/',
        'gem' => 'https://wildfire.example/gemeente/',
        'provincie' => 'https://wildfire.example/provincie/',
        'gewest' => 'https://wildfire.example/gewest/',
        'oorzaak' => 'https://wildfire.example/oorzaak/',
        'vegetatie' => 'https://wildfire.example/vegetatie/',
        'schema' => 'https://schema.org/',
        'geo' => 'http://www.opengis.net/ont/geosparql#',
        'dct' => 'http://purl.org/dc/terms/',
        'prov' => 'http://www.w3.org/ns/prov#',
        'rdfs' => 'http://www.w3.org/2000/01/rdf-schema#',
        'owl' => 'http://www.w3.org/2002/07/owl#',
        'wd' => 'http://www.wikidata.org/entity/',
        'xsd' => 'http://www.w3.org/2001/XMLSchema#',
    ];

    public function prefixes(): string
    {
        $lines = array_map(
            fn (string $prefix, string $uri) => sprintf('@prefix %-11s <%s> .', $prefix.':', $uri),
            array_keys(self::PREFIXES),
            self::PREFIXES,
        );

        return implode("\n", $lines)."\n";
    }

    /**
     * Eén brand en haar geometrie. $activity is de URI van wat de brand maakte (PROV).
     *
     * De geometrie heeft een eigen URI (geometrie:WF000042) en is geen blank node ([ ... ]).
     * Een N3 Patch naar de pod mag geen blank nodes bevatten, en zo is een gegenereerde brand
     * hetzelfde als een toegevoegde.
     *
     * @param  array{name: string, municipality: string, vegetation: string, start: DateTimeImmutable, end: DateTimeImmutable|null, lon: float, lat: float, area: float, cause: string, links?: list<string>}  $fire
     */
    public function fire(string $code, array $fire, string $activity): string
    {
        $point = sprintf('POINT(%.5f %.5f)', $fire['lon'], $fire['lat']);

        $lines = [];
        $lines[] = "brand:{$code} a wf:Wildfire, schema:Event, geo:Feature ;";
        $lines[] = "    dct:identifier \"{$code}\" ;";
        $lines[] = "    schema:name {$this->text($fire['name'])} ;";
        $lines[] = "    schema:startDate {$this->dateTime($fire['start'])} ;";
        if ($fire['end']) {
            $lines[] = "    schema:endDate {$this->dateTime($fire['end'])} ;";
        }
        $lines[] = "    schema:location gem:{$fire['municipality']} ;";
        // Een getal met een punt erin is in Turtle meteen een xsd:decimal.
        $lines[] = '    wf:areaHa '.sprintf('%.2f', $fire['area']).' ;';
        $lines[] = "    wf:cause oorzaak:{$fire['cause']} ;";
        $lines[] = "    wf:vegetation vegetatie:{$fire['vegetation']} ;";
        // Pagina's op andere sites die over deze brand gaan, bv. een krantenartikel.
        // schema:subjectOf betekent precies dat: "een werk dat over dit ding gaat". dct:references
        // past minder goed, want dat zegt dat de brand zelf naar iets verwijst, zoals een tekst naar
        // een bron. Een brand is geen tekst.
        foreach ($fire['links'] ?? [] as $link) {
            $lines[] = "    schema:subjectOf <{$link}> ;";
        }
        $lines[] = "    geo:hasGeometry geometrie:{$code} ;";
        $lines[] = "    prov:wasGeneratedBy <{$activity}> .";
        $lines[] = '';
        $lines[] = "geometrie:{$code} a geo:Geometry ;";
        $lines[] = "    geo:asWKT \"{$point}\"^^geo:wktLiteral .";

        return implode("\n", $lines)."\n";
    }

    // Een Nederlandse tekst, bv. "Genk"@nl. Aanhalingstekens en backslashes moeten ontsnapt worden.
    public function text(string $value): string
    {
        return '"'.addcslashes($value, "\"\\\n\r").'"@nl';
    }

    public function dateTime(DateTimeImmutable $value): string
    {
        return '"'.$value->format('Y-m-d\TH:i:sP').'"^^xsd:dateTime';
    }
}
