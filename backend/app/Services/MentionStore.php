<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

// Bewaart de Webmentions als triples in mentions.ttl in de pod.
//
// Eén vermelding is één webpagina die naar één brand linkt:
//
//   <https://wildfire.example/vermelding/3f2a...> a schema:WebPage ;
//       schema:url <https://iemand.example/blog/heidebrand> ;
//       schema:mentions brand:WF000042 ;
//       schema:name "Heidebrand in Hechtel-Eksel" ;
//       schema:dateModified "2026-12-10T10:00:00+01:00"^^xsd:dateTime ;
//       schema:description "Ik zag rook boven de heide." ;
//       schema:datePublished "2026-12-09T18:00:00+01:00"^^xsd:dateTime ;
//       schema:author <https://wildfire.example/vermelding/3f2a...#auteur> .
//
//   <https://wildfire.example/vermelding/3f2a...#auteur> a schema:Person ;
//       schema:name "Jan" ;
//       schema:url <https://jan.example/> ;
//       schema:image <https://jan.example/jan.jpg> .
//
// De URI van de vermelding komt uit de bron en de brand samen. Stuurt dezelfde pagina opnieuw een
// Webmention, dan krijgt ze dus dezelfde URI en passen we ze aan in plaats van een tweede te maken.
//
// De auteur zou in Turtle meestal een blank node zijn (schema:author [ ... ]), maar een N3 Patch mag
// geen blank nodes bevatten. Daarom krijgt de auteur een eigen URI: die van de vermelding met #auteur
// erachter. Elke vermelding heeft zo haar eigen auteur. Dezelfde persoon kan dus twee keer in de data
// staan, maar een vermelding verwijderen raakt nooit aan een andere, en wat een pagina over haar
// auteur zegt, verandert niets aan wat een andere pagina zei.
//
// schema:name, schema:dateModified en de drie bovenste triples zijn er altijd. De rest hangt af van
// wat de bron met microformats vertelt (zie MentionParser).
class MentionStore
{
    private const FILE = 'mentions.ttl';

    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly PodClient $pod,
        private readonly FireTurtle $turtle,
    ) {}

    /**
     * Een nieuwe vermelding, of nieuwe gegevens voor een bestaande.
     *
     * @param  array{title: string, summary: string|null, published: string|null, permalink: string|null, author: array{name: string, url: string|null, photo: string|null}|null}  $mention
     */
    public function save(string $source, string $code, array $mention): void
    {
        $uri = $this->uri($source, $code);
        $now = (new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels')))->format('Y-m-d\TH:i:sP');
        $new = $this->properties($uri, [...$mention, 'modified' => $now]);
        $old = $this->find($uri);

        if ($old === null) {
            $this->pod->insert(self::FILE, $this->identity($uri, $source, $code).$new, $this->turtle->prefixes());

            return;
        }

        // Een N3 Patch die de oude gegevens verwijdert en de nieuwe in de plaats zet. Wat er nu staat,
        // lazen we net met SPARQL, dus we kunnen de triples letterlijk opsommen. Een solid:where met
        // variabelen kan hier niet: die kent geen OPTIONAL, en niet elke vermelding heeft een auteur.
        $this->pod->patch(self::FILE, where: '', deletes: $this->properties($uri, $old), inserts: $new, prefixes: $this->turtle->prefixes());
    }

    // De bron linkt niet meer naar de brand, of bestaat niet meer: de vermelding gaat weg, met haar auteur.
    public function delete(string $source, string $code): bool
    {
        $uri = $this->uri($source, $code);
        $old = $this->find($uri);

        if ($old === null) {
            return false;
        }

        $this->pod->patch(
            self::FILE,
            where: '',
            deletes: $this->identity($uri, $source, $code).$this->properties($uri, $old),
            inserts: '',
            prefixes: $this->turtle->prefixes(),
        );

        return true;
    }

    // Het korte nummer van een vermelding. Hetzelfde voor dezelfde bron en brand.
    public function id(string $source, string $code): string
    {
        return substr(hash('sha256', "{$source} {$code}"), 0, 16);
    }

    public function uri(string $source, string $code): string
    {
        return 'https://wildfire.example/vermelding/'.$this->id($source, $code);
    }

    // Wat nooit verandert aan een vermelding: wat ze is, welke pagina het is en over welke brand.
    private function identity(string $uri, string $source, string $code): string
    {
        return "<{$uri}> a schema:WebPage .\n"
            ."<{$uri}> schema:url <{$source}> .\n"
            ."<{$uri}> schema:mentions brand:{$code} .\n";
    }

    /**
     * Wat wel kan veranderen, als losse triples. Dezelfde functie schrijft de nieuwe triples en somt
     * de oude op om ze te verwijderen, zo zijn die twee altijd op dezelfde manier geschreven.
     *
     * @param  array{title: string, modified: string, summary: string|null, published: string|null, permalink: string|null, author: array{name: string, url: string|null, photo: string|null}|null}  $mention
     */
    private function properties(string $uri, array $mention): string
    {
        $lines = [
            "<{$uri}> schema:name {$this->literal($mention['title'])} .",
            "<{$uri}> schema:dateModified {$this->dateTime($mention['modified'])} .",
        ];

        if ($mention['summary'] !== null) {
            $lines[] = "<{$uri}> schema:description {$this->literal($mention['summary'])} .";
        }
        if ($mention['published'] !== null) {
            $lines[] = "<{$uri}> schema:datePublished {$this->dateTime($mention['published'])} .";
        }
        // Het vaste adres van het bericht (u-url), als dat een ander adres is dan de bron.
        if ($mention['permalink'] !== null) {
            $lines[] = "<{$uri}> schema:sameAs <{$mention['permalink']}> .";
        }

        if ($mention['author'] !== null) {
            $author = "{$uri}#auteur";
            $lines[] = "<{$uri}> schema:author <{$author}> .";
            $lines[] = "<{$author}> a schema:Person .";
            $lines[] = "<{$author}> schema:name {$this->literal($mention['author']['name'])} .";
            if ($mention['author']['url'] !== null) {
                $lines[] = "<{$author}> schema:url <{$mention['author']['url']}> .";
            }
            if ($mention['author']['photo'] !== null) {
                $lines[] = "<{$author}> schema:image <{$mention['author']['photo']}> .";
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * De vermelding zoals ze nu in de pod staat, of null als ze er niet is.
     *
     * @return array{title: string, modified: string, summary: string|null, published: string|null, permalink: string|null, author: array{name: string, url: string|null, photo: string|null}|null}|null
     */
    private function find(string $uri): ?array
    {
        // De zoekopdracht begint bij twee triples die er altijd zijn. De OPTIONAL's vullen enkel aan.
        $row = $this->sparql->select(<<<SPARQL
            PREFIX schema: <https://schema.org/>
            SELECT ?titel ?datum ?fragment ?gepubliceerd ?permalink ?auteurNaam ?auteurUrl ?auteurFoto WHERE {
              <{$uri}> schema:name ?titel ;
                       schema:dateModified ?datum .
              OPTIONAL { <{$uri}> schema:description ?fragment }
              OPTIONAL { <{$uri}> schema:datePublished ?gepubliceerd }
              OPTIONAL { <{$uri}> schema:sameAs ?permalink }
              OPTIONAL { <{$uri}#auteur> schema:name ?auteurNaam }
              OPTIONAL { <{$uri}#auteur> schema:url ?auteurUrl }
              OPTIONAL { <{$uri}#auteur> schema:image ?auteurFoto }
            }
            LIMIT 1
            SPARQL)[0] ?? null;

        if ($row === null || ! isset($row['titel'], $row['datum'])) {
            return null;
        }

        return [
            'title' => $row['titel'],
            'modified' => $row['datum'],
            'summary' => $row['fragment'] ?? null,
            'published' => $row['gepubliceerd'] ?? null,
            'permalink' => $row['permalink'] ?? null,
            'author' => isset($row['auteurNaam']) ? [
                'name' => $row['auteurNaam'],
                'url' => $row['auteurUrl'] ?? null,
                'photo' => $row['auteurFoto'] ?? null,
            ] : null,
        ];
    }

    // Tekst zonder taal: we weten niet in welke taal de pagina van iemand anders is.
    private function literal(string $value): string
    {
        return '"'.addcslashes($value, "\"\\\n\r").'"';
    }

    private function dateTime(string $value): string
    {
        return $this->literal($value).'^^xsd:dateTime';
    }
}
