<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;

// Bewaart de Webmentions als triples in mentions.ttl in de pod.
//
// Eén vermelding is één webpagina die naar één brand linkt:
//
//   vermelding:3f2a... a schema:WebPage ;
//       schema:url <https://iemand.example/blog/heidebrand> ;
//       schema:mentions brand:WF000042 ;
//       schema:name "Heidebrand in Hechtel-Eksel" ;
//       schema:dateModified "2026-12-10T10:00:00+01:00"^^xsd:dateTime .
//
// De URI van de vermelding komt uit de bron en de brand samen. Stuurt dezelfde pagina opnieuw een
// Webmention, dan krijgt ze dus dezelfde URI en passen we ze aan in plaats van een tweede te maken.
class MentionStore
{
    private const FILE = 'mentions.ttl';

    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly PodClient $pod,
        private readonly FireTurtle $turtle,
    ) {}

    // Een nieuwe vermelding, of een nieuwe titel en datum voor een bestaande.
    public function save(string $source, string $code, string $title): void
    {
        $uri = $this->uri($source, $code);
        $now = $this->turtle->dateTime(new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels')));
        $name = $this->literal($title);

        if ($this->exists($uri)) {
            // Een N3 Patch met where: zoek de oude titel en datum (?titel en ?datum), verwijder ze en
            // zet de nieuwe in de plaats.
            $this->pod->patch(
                self::FILE,
                where: "<{$uri}> schema:name ?titel ; schema:dateModified ?datum .",
                deletes: "<{$uri}> schema:name ?titel ; schema:dateModified ?datum .",
                inserts: "<{$uri}> schema:name {$name} ; schema:dateModified {$now} .",
                prefixes: $this->turtle->prefixes(),
            );

            return;
        }

        $this->pod->insert(self::FILE, <<<TURTLE
            <{$uri}> a schema:WebPage ;
                schema:url <{$source}> ;
                schema:mentions brand:{$code} ;
                schema:name {$name} ;
                schema:dateModified {$now} .

            TURTLE, $this->turtle->prefixes());
    }

    // De bron linkt niet meer naar de brand, of bestaat niet meer: de vermelding gaat weg.
    public function delete(string $source, string $code): bool
    {
        $uri = $this->uri($source, $code);

        if (! $this->exists($uri)) {
            return false;
        }

        $this->pod->patch(
            self::FILE,
            where: "<{$uri}> schema:name ?titel ; schema:dateModified ?datum .",
            deletes: "<{$uri}> a schema:WebPage ; schema:url <{$source}> ; schema:mentions brand:{$code} ; schema:name ?titel ; schema:dateModified ?datum .",
            inserts: '',
            prefixes: $this->turtle->prefixes(),
        );

        return true;
    }

    public function uri(string $source, string $code): string
    {
        return 'https://wildfire.example/vermelding/'.substr(hash('sha256', "{$source} {$code}"), 0, 16);
    }

    private function exists(string $uri): bool
    {
        return $this->sparql->select(<<<SPARQL
            PREFIX schema: <https://schema.org/>
            SELECT ?titel WHERE { <{$uri}> schema:name ?titel } LIMIT 1
            SPARQL) !== [];
    }

    // Tekst zonder taal: we weten niet in welke taal de pagina van iemand anders is.
    private function literal(string $value): string
    {
        return '"'.addcslashes($value, "\"\\\n\r").'"';
    }
}
