<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\File;
use XMLWriter;

// Schrijft de RSS-feeds als gewone XML-bestanden in storage/app/feeds/.
// Een feedlezer vraagt een feed vaak op, maar er komt zelden een brand bij. Daarom maken we het bestand
// enkel opnieuw als er iets verandert (zie WriteFeeds). Opvragen kost dan geen SPARQL: RssController
// leest enkel het bestand en stuurt het door.
/**
 * @phpstan-type Filters array{region?: list<string>, province?: string, municipality?: string, cause?: string, vegetation?: string, min_area?: int|float|string, max_area?: int|float|string}
 * @phpstan-type Feed array{path: string, group: string, title: string, name: string, area: string|null, filters: Filters}
 */
class FeedWriter
{
    // Hoeveel cijfers na de komma een plaats in een feed krijgt.
    private const POINT_DECIMALS = 2;

    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
    ) {}

    /**
     * Alle feeds: één met alles, één per provincie, één voor Brussel, één per gemeente en één per vegetatie.
     * path is waar de feed staat onder /feeds/, filters zijn dezelfde als op de kaart.
     * name is de korte naam (Genk), area is bij een gemeente de provincie of het gewest waar ze in ligt.
     *
     * @return list<Feed>
     */
    public function feeds(): array
    {
        /** @var array<string, array{name: string, region: string}> $provinces */
        $provinces = config('wildfire.provinces');
        /** @var array<string, array{name: string, code: string}> $regions */
        $regions = config('wildfire.regions');

        $feeds = [[
            'path' => 'alle.xml',
            'group' => 'alle',
            'title' => 'Alle natuurbranden',
            'name' => 'Alle natuurbranden',
            'area' => null,
            'filters' => [],
        ]];

        foreach ($provinces as $slug => $province) {
            $feeds[] = [
                'path' => "provincie/{$slug}.xml",
                'group' => 'provincie',
                'title' => "Natuurbranden in {$province['name']}",
                'name' => $province['name'],
                'area' => null,
                'filters' => ['province' => $slug],
            ];
        }

        // Brussel is een gewest zonder provincies (zie places.ttl). Een gemeente hangt er rechtstreeks
        // onder, dus krijgt het gewest zelf een feed. Samen met de tien provincies zijn dat er elf.
        foreach ($regions as $slug => $region) {
            if (! in_array($slug, array_column($provinces, 'region'), true)) {
                $feeds[] = [
                    'path' => "gewest/{$slug}.xml",
                    'group' => 'provincie',
                    'title' => "Natuurbranden in {$region['name']}",
                    'name' => $region['name'],
                    'area' => null,
                    'filters' => ['region' => [$region['code']]],
                ];
            }
        }

        /** @var array<string, array{name: string, province?: string, region?: string}> $municipalities */
        $municipalities = config('wildfire.municipalities');

        foreach ($municipalities as $slug => $municipality) {
            $feeds[] = [
                'path' => "gemeente/{$slug}.xml",
                'group' => 'gemeente',
                'title' => "Natuurbranden in {$municipality['name']}",
                'name' => $municipality['name'],
                'area' => isset($municipality['province'])
                    ? $provinces[$municipality['province']]['name']
                    : $regions[$municipality['region'] ?? '']['name'] ?? null,
                'filters' => ['municipality' => $slug],
            ];
        }

        foreach (config('wildfire.vegetations') as $slug => $vegetation) {
            $feeds[] = [
                'path' => "vegetatie/{$slug}.xml",
                'group' => 'vegetatie',
                'title' => "Natuurbranden: {$vegetation['name']}",
                'name' => $vegetation['name'],
                'area' => null,
                'filters' => ['vegetation' => $slug],
            ];
        }

        return $feeds;
    }

    /**
     * De feeds van één gemeente: die van de gemeente zelf en die van haar provincie (of van Brussel).
     * De brandpagina verwijst hiernaar, zodat een feedlezer ze vanzelf vindt.
     *
     * @return list<Feed>
     */
    public function feedsFor(string $municipality): array
    {
        /** @var array{province?: string, region?: string} $place */
        $place = config("wildfire.municipalities.{$municipality}", []);
        $region = config('wildfire.regions.'.($place['region'] ?? '').'.code');

        return array_values(array_filter($this->feeds(), fn (array $feed) => $feed['filters'] !== [] && (
            ($feed['filters']['municipality'] ?? null) === $municipality
            || ($feed['filters']['province'] ?? null) === ($place['province'] ?? false)
            || in_array($region, $feed['filters']['region'] ?? [], true)
        )));
    }

    /**
     * Schrijft alle feeds opnieuw, bv. na scripts/load.sh.
     *
     * @return list<string> de paden die geschreven zijn
     */
    public function writeAll(): array
    {
        return $this->writeWhere(fn () => true);
    }

    /**
     * Schrijft enkel de feeds waar een nieuwe brand in hoort: alle, die van haar gemeente, die van haar
     * provincie (of Brussel) en die van haar vegetatie. De andere feeds blijven zoals ze zijn.
     *
     * @return list<string>
     */
    public function writeFor(string $municipality, string $vegetation): array
    {
        $places = array_column($this->feedsFor($municipality), 'path');

        return $this->writeWhere(fn (array $feed) => $feed['filters'] === []
            || in_array($feed['path'], $places, true)
            || ($feed['filters']['vegetation'] ?? null) === $vegetation);
    }

    public function directory(): string
    {
        return rtrim((string) config('wildfire.feed_path'), '/');
    }

    /**
     * De nieuwste branden die aan de filters voldoen, zoals ze in een feed komen.
     *
     * @param  Filters  $filters
     * @return list<array<string, string>>
     */
    public function rows(array $filters): array
    {
        return $this->sparql->select($this->queries->feed($filters, (int) config('wildfire.feed_size')));
    }

    /**
     * @param  callable(Feed): bool  $keep
     * @return list<string>
     */
    private function writeWhere(callable $keep): array
    {
        $written = [];

        foreach ($this->feeds() as $feed) {
            if ($keep($feed)) {
                $this->write($feed);
                $written[] = $feed['path'];
            }
        }

        return $written;
    }

    /**
     * @param  Feed  $feed
     */
    private function write(array $feed): void
    {
        $file = $this->directory().'/'.$feed['path'];
        $xml = $this->render($feed['title'], "/feeds/{$feed['path']}", $this->rows($feed['filters']));

        // Staan er nog dezelfde branden in, dan blijft het bestand zoals het is. Zo houdt de feed zijn
        // ETag en Last-Modified, en krijgt een feedlezer verder 304 (zie RssController).
        if (File::exists($file) && $this->withoutBuildDate(File::get($file)) === $this->withoutBuildDate($xml)) {
            return;
        }

        File::ensureDirectoryExists(dirname($file));

        // Eerst naar een tijdelijk bestand en dan hernoemen. Zo leest een feedlezer nooit een half bestand.
        File::put("{$file}.tmp", $xml);
        File::move("{$file}.tmp", $file);
    }

    // lastBuildDate is het enige dat bij elke keer schrijven anders is.
    private function withoutBuildDate(string $xml): string
    {
        return (string) preg_replace('#<lastBuildDate>.*?</lastBuildDate>#', '', $xml);
    }

    /**
     * RSS 2.0. Een channel met de feed zelf en een item per brand, de nieuwste eerst.
     * self is het adres van de feed op de site, bv. /feeds/alle.xml.
     *
     * @param  list<array<string, string>>  $rows
     */
    public function render(string $title, string $self, array $rows, ?DateTimeImmutable $built = null): string
    {
        $site = rtrim((string) config('wildfire.frontend_url'), '/');
        $built ??= new DateTimeImmutable;

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->setIndentString('  ');
        $xml->startDocument('1.0', 'UTF-8');

        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        // Atom voor één ding: de link naar de feed zelf. De W3C-validator raadt dat aan.
        $xml->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
        // GeoRSS voor de plaats van een brand (georss:point).
        $xml->writeAttribute('xmlns:georss', 'http://www.georss.org/georss');

        $xml->startElement('channel');
        $xml->writeElement('title', "{$title} | Wildfire Cases Linked");
        $xml->writeElement('link', "{$site}/");
        $xml->writeElement('description', "De nieuwste natuurbranden in België. {$title}. Alle data is fictief.");
        $xml->writeElement('language', 'nl-BE');
        $xml->writeElement('lastBuildDate', $built->setTimezone(new DateTimeZone('Europe/Brussels'))->format(DATE_RSS));

        $xml->startElement('atom:link');
        $xml->writeAttribute('href', $site.$self);
        $xml->writeAttribute('rel', 'self');
        $xml->writeAttribute('type', 'application/rss+xml');
        $xml->endElement();

        foreach ($rows as $row) {
            $area = number_format((float) $row['ha'], 2, ',', '.');
            $point = $this->roundedPoint($row['wkt'] ?? '');

            $xml->startElement('item');
            $xml->writeElement('title', "{$row['name']} ({$row['code']})");
            $xml->writeElement('link', "{$site}/brand/{$row['code']}");
            $xml->writeElement('description', "Een brand in {$row['gemeente']} van ongeveer {$area} ha. Vegetatie: {$row['vegetatie']}. Oorzaak: {$row['oorzaak']}.");
            $xml->writeElement('pubDate', (new DateTimeImmutable($row['start']))->format(DATE_RSS));
            $xml->writeElement('category', $row['vegetatie']);
            $xml->writeElement('category', $row['gemeente']);

            // De guid is de URI van de brand in de linked data. Het is geen adres dat je kan openen,
            // daarom isPermaLink="false".
            $xml->startElement('guid');
            $xml->writeAttribute('isPermaLink', 'false');
            $xml->text("https://wildfire.example/brand/{$row['code']}");
            $xml->endElement();

            if ($point !== null) {
                $xml->writeElement('georss:point', $point);
            }

            $xml->endElement();
        }

        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    // De plaats van een brand voor in de feed: eerst de breedtegraad, dan de lengtegraad (zo wil GeoRSS het),
    // afgerond op 2 cijfers na de komma. Dat is ongeveer 1 km. De exacte plek komt nooit in een feed.
    private function roundedPoint(string $wkt): ?string
    {
        if (! preg_match('/POINT\s*\(\s*(-?[0-9.]+)\s+(-?[0-9.]+)\s*\)/i', $wkt, $match)) {
            return null;
        }

        return number_format((float) $match[2], self::POINT_DECIMALS, '.', '').' '.number_format((float) $match[1], self::POINT_DECIMALS, '.', '');
    }
}
