<?php

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\File;
use XMLWriter;

// Schrijft de RSS-feeds als gewone XML-bestanden in public/feeds/.
// Een feedlezer vraagt een feed vaak op, maar er komt zelden een brand bij. Daarom maken we het bestand
// enkel opnieuw als er iets verandert (zie WriteFeeds). Opvragen kost dan niets: geen PHP, geen SPARQL.
class FeedWriter
{
    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
    ) {}

    /**
     * Alle feeds: één met alles, één per provincie en één per vegetatie.
     * path is waar de feed staat onder /feeds/, filters zijn dezelfde als op de kaart.
     *
     * @return list<array{path: string, group: string, title: string, filters: array{province?: string, vegetation?: string}}>
     */
    public function feeds(): array
    {
        $feeds = [[
            'path' => 'alle.xml',
            'group' => 'alle',
            'title' => 'Alle natuurbranden',
            'filters' => [],
        ]];

        foreach (config('wildfire.provinces') as $slug => $province) {
            $feeds[] = [
                'path' => "provincie/{$slug}.xml",
                'group' => 'provincie',
                'title' => "Natuurbranden in {$province['name']}",
                'filters' => ['province' => $slug],
            ];
        }

        foreach (config('wildfire.vegetations') as $slug => $vegetation) {
            $feeds[] = [
                'path' => "vegetatie/{$slug}.xml",
                'group' => 'vegetatie',
                'title' => "Natuurbranden: {$vegetation['name']}",
                'filters' => ['vegetation' => $slug],
            ];
        }

        return $feeds;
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
     * Schrijft enkel de feeds waar een nieuwe brand in hoort: alle, die van haar provincie en die van haar vegetatie.
     * Een brand in Brussel heeft geen provincie, dan blijven de provinciefeeds zoals ze zijn.
     *
     * @return list<string>
     */
    public function writeFor(?string $province, string $vegetation): array
    {
        return $this->writeWhere(fn (array $feed) => $feed['filters'] === []
            || ($feed['filters']['province'] ?? null) === $province
            || ($feed['filters']['vegetation'] ?? null) === $vegetation);
    }

    public function directory(): string
    {
        return rtrim((string) config('wildfire.feed_path'), '/');
    }

    /**
     * @param  callable(array{path: string, group: string, title: string, filters: array{province?: string, vegetation?: string}}): bool  $keep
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
     * @param  array{path: string, group: string, title: string, filters: array{province?: string, vegetation?: string}}  $feed
     */
    private function write(array $feed): void
    {
        $rows = $this->sparql->select($this->queries->feed($feed['filters'], (int) config('wildfire.feed_size')));
        $file = $this->directory().'/'.$feed['path'];

        File::ensureDirectoryExists(dirname($file));

        // Eerst naar een tijdelijk bestand en dan hernoemen. Zo leest een feedlezer nooit een half bestand.
        File::put("{$file}.tmp", $this->xml($feed, $rows));
        File::move("{$file}.tmp", $file);
    }

    /**
     * RSS 2.0. Een channel met de feed zelf en een item per brand, de nieuwste eerst.
     *
     * @param  array{path: string, group: string, title: string, filters: array{province?: string, vegetation?: string}}  $feed
     * @param  list<array<string, string>>  $rows
     */
    private function xml(array $feed, array $rows): string
    {
        $site = rtrim((string) config('wildfire.frontend_url'), '/');

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->setIndentString('  ');
        $xml->startDocument('1.0', 'UTF-8');

        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        // Atom voor één ding: de link naar de feed zelf. De W3C-validator raadt dat aan.
        $xml->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');

        $xml->startElement('channel');
        $xml->writeElement('title', "{$feed['title']} | Wildfire Cases Linked");
        $xml->writeElement('link', "{$site}/");
        $xml->writeElement('description', "De nieuwste natuurbranden in België. {$feed['title']}. Alle data is fictief.");
        $xml->writeElement('language', 'nl-BE');
        $xml->writeElement('lastBuildDate', (new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels')))->format(DATE_RSS));

        $xml->startElement('atom:link');
        $xml->writeAttribute('href', "{$site}/feeds/{$feed['path']}");
        $xml->writeAttribute('rel', 'self');
        $xml->writeAttribute('type', 'application/rss+xml');
        $xml->endElement();

        foreach ($rows as $row) {
            $id = (int) substr($row['code'], 2);
            $area = number_format((float) $row['ha'], 2, ',', '.');

            $xml->startElement('item');
            $xml->writeElement('title', "{$row['name']} ({$row['code']})");
            $xml->writeElement('link', "{$site}/branden/{$id}");
            $xml->writeElement('description', "Een brand in {$row['gemeente']} van {$area} ha. Vegetatie: {$row['vegetatie']}. Oorzaak: {$row['oorzaak']}.");
            $xml->writeElement('pubDate', (new DateTimeImmutable($row['start']))->format(DATE_RSS));
            $xml->writeElement('category', $row['vegetatie']);
            $xml->writeElement('category', $row['gemeente']);

            // De guid is de URI van de brand in de linked data. Het is geen adres dat je kan openen,
            // daarom isPermaLink="false".
            $xml->startElement('guid');
            $xml->writeAttribute('isPermaLink', 'false');
            $xml->text("https://wildfire.example/brand/{$row['code']}");
            $xml->endElement();

            $xml->endElement();
        }

        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }
}
