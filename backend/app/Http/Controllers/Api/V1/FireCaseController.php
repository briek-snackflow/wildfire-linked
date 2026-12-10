<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\FireCaseFilterRequest;
use App\Services\FireQueryBuilder;
use App\Services\SparqlClient;
use Illuminate\Http\JsonResponse;
use UnexpectedValueException;

// De branden voor de kaart en de detailpagina. Alles komt via SPARQL uit de Solid pod.
class FireCaseController extends Controller
{
    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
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
            'mentions' => array_map(fn (array $mention) => [
                'source' => $mention['bron'],
                'title' => $mention['titel'],
                'received_at' => $mention['datum'],
            ], $this->sparql->select($this->queries->mentions($code))),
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
