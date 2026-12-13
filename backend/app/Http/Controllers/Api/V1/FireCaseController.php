<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\FireCaseFilterRequest;
use App\Services\FeedWriter;
use App\Services\FireQueryBuilder;
use App\Services\Osrm;
use App\Services\SparqlClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use UnexpectedValueException;

// De branden voor de kaart en de detailpagina. Alles komt via SPARQL uit de Solid pod.
class FireCaseController extends Controller
{
    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
        private readonly FeedWriter $feeds,
    ) {}

    // Alle branden die aan de filters voldoen, als GeoJSON. De query zelf gaat mee, zodat de
    // frontend kan tonen welke SPARQL er achter de kaart zit.
    public function geojson(FireCaseFilterRequest $request): JsonResponse
    {
        /** @var array{year?: int|string, from?: string, to?: string, region?: list<string>, province?: string, municipality?: string, cause?: string, vegetation?: string, min_area?: int|float|string, max_area?: int|float|string} $filters */
        $filters = $request->validated();
        $query = $this->queries->fires($filters);

        $features = array_map(fn (array $row) => [
            'type' => 'Feature',
            'id' => $this->number($row['code']),
            'geometry' => $this->point($row['wkt']),
            'properties' => [
                'case_code' => $row['code'],
                'detected_at' => $row['start'],
                'status' => $this->status($row),
                'municipality' => $row['gemeente'],
                'area_ha' => $row['ha'],
                'has_perimeter' => false,
            ],
        ], $this->sparql->select($query));

        return response()->json([
            'type' => 'FeatureCollection',
            'features' => $features,
            'query' => $query,
        ]);
    }

    // Eén brand voor de brandpagina. Het id in de URL is het nummer uit de code: 42 is WF000042.
    public function show(int $id): JsonResponse
    {
        $code = sprintf('WF%06d', $id);
        $row = $this->sparql->select($this->queries->fire($code))[0] ?? null;

        if ($row === null) {
            return response()->json(['message' => 'Deze brand bestaat niet.'], 404);
        }

        $province = isset($row['provincie'])
            ? ['id' => $this->slug($row['provincie']), 'name' => $row['provincieNaam']]
            : null;

        // Enkel wat echt in de linked data zit. De velden uit het teamproject die hier altijd leeg
        // waren (zone, schade, kenmerken, bronnen, ...) zijn weg.
        return response()->json(['data' => [
            'id' => $id,
            'case_code' => $code,
            'uri' => "https://wildfire.example/brand/{$code}",
            'name' => $row['name'],
            'detected_at' => $row['start'],
            'ended_at' => $row['end'] ?? null,
            'year' => (int) substr($row['start'], 0, 4),
            'status' => $this->status($row),
            'area_ha' => $row['ha'],
            'location' => $this->point($row['wkt']),
            'municipality' => [
                'id' => $this->slug($row['plaats']),
                'name' => $row['gemeente'],
                'region' => $row['gewest'],
                'province' => $province,
                // owl:sameAs uit places.ttl, bv. http://www.wikidata.org/entity/Q189692.
                'wikidata' => $row['wikidata'] ?? null,
            ],
            'cause' => $this->cause($code),
            'vegetation' => isset($row['vegetatie'])
                ? ['id' => $this->slug($row['vegetatie']), 'name' => $row['vegetatieNaam']]
                : null,
            // De RSS-feeds van haar gemeente en haar provincie (of Brussel), voor <link rel="alternate">.
            'feeds' => array_map(
                fn (array $feed) => ['title' => $feed['title'], 'url' => "/feeds/{$feed['path']}"],
                $this->feeds->feedsFor($this->slug($row['plaats'])),
            ),
            // Alles hier is gewone tekst of een URL, nooit HTML (zie MentionParser).
            'mentions' => array_map(fn (array $mention) => [
                'source' => $mention['bron'],
                'title' => $mention['titel'],
                'received_at' => $mention['datum'],
                'summary' => $mention['fragment'] ?? null,
                'published_at' => $mention['gepubliceerd'] ?? null,
                'permalink' => $mention['permalink'] ?? null,
                'author' => isset($mention['auteurNaam']) ? [
                    'name' => $mention['auteurNaam'],
                    'url' => $mention['auteurUrl'] ?? null,
                    'photo' => $mention['auteurFoto'] ?? null,
                ] : null,
            ], $this->sparql->select($this->queries->mentions($code))),
            // Pagina's op andere sites over deze brand (schema:subjectOf).
            'links' => array_column($this->sparql->select($this->queries->links($code)), 'link'),
        ]]);
    }

    // De graaf rond één brand, voor de tekening met p5. graph is JSON-LD zoals Comunica het geeft:
    // een lijst knopen met hun @id en eigenschappen. De query gaat mee, zodat je ziet waar het vandaan komt.
    public function graph(int $id): JsonResponse
    {
        $code = sprintf('WF%06d', $id);
        $query = $this->queries->graph($code);
        $graph = json_decode($this->sparql->construct($query, 'application/ld+json'), true);

        if (! is_array($graph) || $graph === []) {
            return response()->json(['message' => 'Deze brand bestaat niet.'], 404);
        }

        return response()->json(['graph' => $graph, 'query' => $query]);
    }

    // Wat Wikidata over de gemeente van de brand weet (inwoners, oppervlakte, burgemeester, website,
    // foto), met één SPARQL-query die de pod en Wikidata samen bevraagt (SERVICE).
    // Via Comunica duurt dat soms een halve minuut. Daarom bewaren we het antwoord een dag: zo'n
    // gegeven verandert zelden, en zo vragen we Wikidata niet bij elk bezoek opnieuw.
    public function wikidata(int $id): JsonResponse
    {
        $code = sprintf('WF%06d', $id);
        $query = $this->queries->wikidata($code);

        try {
            // Niets gevonden (null) bewaart Cache niet, dus dan wordt de volgende keer opnieuw gevraagd.
            $row = Cache::remember("wikidata.{$code}", now()->addDay(), function () use ($query) {
                return $this->sparql->select($query, timeout: 45)[0] ?? null;
            });
        } catch (ConnectionException|RequestException) {
            return response()->json(['message' => 'Wikidata antwoordt nu niet. Probeer later opnieuw.'], 503);
        }

        if ($row === null) {
            return response()->json(['message' => 'Wikidata weet niets over de gemeente van deze brand.'], 404);
        }

        return response()->json([
            'wikidata' => [
                'uri' => $row['wikidata'],
                'municipality' => $row['gemeente'],
                'population' => (int) $row['inwoners'],
                'area_km2' => isset($row['oppervlakte']) ? (float) $row['oppervlakte'] : null,
                'mayor' => $row['burgemeester'] ?? null,
                'website' => $row['website'] ?? null,
                'image' => $row['foto'] ?? null,
            ],
            'query' => $query,
        ]);
    }

    // De snelste brandweerpost en de route naar de brand, berekend door OSRM.
    // Eerst de rijtijd van alle posten naar de brand in één vraag (table), dan de weg van de snelste
    // (route). Een route verandert niet, dus bewaren we ze een week.
    public function route(int $id, Osrm $osrm): JsonResponse
    {
        $code = sprintf('WF%06d', $id);
        $fire = $this->sparql->select($this->queries->fire($code))[0] ?? null;

        if ($fire === null) {
            return response()->json(['message' => 'Deze brand bestaat niet.'], 404);
        }

        try {
            $result = Cache::remember("route.{$code}", now()->addWeek(), function () use ($fire, $osrm) {
                $target = $this->point($fire['wkt'])['coordinates'];
                $stations = array_map(fn (array $row) => [
                    'uri' => $row['post'],
                    'name' => $row['naam'],
                    'coordinates' => $this->point($row['wkt'])['coordinates'],
                ], $this->sparql->select($this->queries->stations()));

                $times = $osrm->table(array_column($stations, 'coordinates'), $target);

                // De posten van snel naar traag. Een post zonder route (null) komt achteraan.
                $ranked = array_map(fn (array $station, array $time) => [...$station, ...$time], $stations, $times);
                usort($ranked, fn (array $a, array $b) => ($a['duration'] ?? INF) <=> ($b['duration'] ?? INF));

                $best = $ranked[0];

                return [
                    'station' => ['uri' => $best['uri'], 'name' => $best['name'], 'coordinates' => $best['coordinates']],
                    'route' => $osrm->route($best['coordinates'], $target),
                    // De drie snelste, om te tonen dat er echt vergeleken is.
                    'candidates' => array_slice(array_map(fn (array $station) => [
                        'name' => $station['name'],
                        'duration' => $station['duration'],
                        'distance' => $station['distance'],
                    ], $ranked), 0, 3),
                ];
            });
        } catch (ConnectionException|RequestException|RuntimeException) {
            return response()->json(['message' => 'De route kon niet berekend worden. OSRM antwoordt nu niet.'], 503);
        }

        return response()->json($result);
    }

    /**
     * De oorzaak met labels in vier talen, en de bredere oorzaak als parent.
     *
     * @return array<string, mixed>|null
     */
    private function cause(string $code): ?array
    {
        $rows = $this->sparql->select($this->queries->fireCause($code));

        if ($rows === []) {
            return null;
        }

        $cause = $rows[0]['oorzaak'];
        $concepts = [];

        foreach ($rows as $row) {
            $slug = $this->slug($row['begrip']);
            $concepts[$row['begrip']] ??= ['id' => $slug, 'code' => $slug];
            // Het label is bv. "Sigaret" met taal nl, dat wordt label_nl.
            $concepts[$row['begrip']]['label_'.$row['taal']] = $row['label'];
        }

        $parents = array_values(array_filter(array_keys($concepts), fn (string $uri) => $uri !== $cause));

        return [
            ...$concepts[$cause],
            'parent' => $parents === [] ? null : $concepts[$parents[0]],
        ];
    }

    /**
     * Uitgedoofd (complete) als het einde gekend is, anders registered.
     *
     * @param  array<string, string>  $row
     */
    private function status(array $row): string
    {
        return isset($row['end']) ? 'complete' : 'registered';
    }

    // "WF000042" wordt 42.
    private function number(string $code): int
    {
        return (int) substr($code, 2);
    }

    // Het laatste stuk van een URI: https://wildfire.example/gemeente/genk wordt genk.
    private function slug(string $uri): string
    {
        return basename($uri);
    }

    /**
     * "POINT(5.34369 51.12981)" wordt een GeoJSON-punt. In WKT staat de lengtegraad eerst, net als in GeoJSON.
     *
     * @return array{type: 'Point', coordinates: array{float, float}}
     */
    private function point(string $wkt): array
    {
        if (! preg_match('/POINT\s*\(\s*(\S+)\s+(\S+)\s*\)/i', $wkt, $match)) {
            throw new UnexpectedValueException("Dit is geen WKT-punt: {$wkt}");
        }

        return ['type' => 'Point', 'coordinates' => [(float) $match[1], (float) $match[2]]];
    }
}
