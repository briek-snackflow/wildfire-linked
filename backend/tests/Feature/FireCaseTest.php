<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// Comunica nadoen: elke SPARQL-query krijgt deze rijen terug, in het formaat van SPARQL JSON.
function fakeSparql(array ...$rows): void
{
    $bindings = array_map(
        fn (array $row) => array_map(fn (string $value) => ['type' => 'literal', 'value' => $value], $row),
        $rows,
    );

    Http::fake(['*' => Http::response(['head' => ['vars' => []], 'results' => ['bindings' => $bindings]])]);
}

it('turns the SPARQL rows into GeoJSON', function () {
    fakeSparql([
        'code' => 'WF000042',
        'start' => '2021-04-04T18:35:00+02:00',
        'end' => '2021-04-04T23:35:00+02:00',
        'ha' => '7.67',
        'wkt' => 'POINT(5.34369 51.12981)',
        'gemeente' => 'Hechtel-Eksel',
    ]);

    $this->getJson('/api/v1/fire-cases/geojson')
        ->assertOk()
        ->assertJsonPath('type', 'FeatureCollection')
        ->assertJsonPath('features.0.id', 42)
        ->assertJsonPath('features.0.geometry.coordinates', [5.34369, 51.12981])
        ->assertJsonPath('features.0.properties.case_code', 'WF000042')
        ->assertJsonPath('features.0.properties.status', 'complete')
        ->assertJsonPath('features.0.properties.municipality', 'Hechtel-Eksel')
        ->assertJsonStructure(['query']);
});

it('says the end is unknown when there is no end date', function () {
    fakeSparql([
        'code' => 'WF000001',
        'start' => '2020-03-01T10:00:00+01:00',
        'ha' => '0.50',
        'wkt' => 'POINT(5.5 50.96)',
        'gemeente' => 'Genk',
    ]);

    $this->getJson('/api/v1/fire-cases/geojson')
        ->assertJsonPath('features.0.properties.status', 'registered');
});

it('sends the filters as SPARQL', function () {
    fakeSparql();

    $this->getJson('/api/v1/fire-cases/geojson?province=limburg&cause=menselijk&year=2024')->assertOk();

    Http::assertSent(fn (Request $request) => str_contains($request['query'], 'provincie:limburg')
        && str_contains($request['query'], 'oorzaak:menselijk')
        && str_contains($request['query'], 'YEAR(?start) = 2024'));
});

it('refuses filters that are not known', function (string $query, string $field) {
    fakeSparql();

    $this->getJson("/api/v1/fire-cases/geojson?{$query}")
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    Http::assertNothingSent();
})->with([
    'year' => ['year=abc', 'year'],
    'province' => ['province=limburg%20%7D', 'province'],
    'municipality' => ['municipality=atlantis', 'municipality'],
    'region' => ['region[]=mars', 'region.0'],
    'cause' => ['cause=sigaret%3E%20%3Fx', 'cause'],
    'vegetation' => ['vegetation=gras', 'vegetation'],
    'area' => ['min_area=-1', 'min_area'],
]);

it('gives one fire', function () {
    Http::fakeSequence()
        ->push(['results' => ['bindings' => [[
            'name' => ['value' => 'Heidebrand Hechtel-Eksel'],
            'start' => ['value' => '2021-04-04T18:35:00+02:00'],
            'ha' => ['value' => '7.67'],
            'wkt' => ['value' => 'POINT(5.34369 51.12981)'],
            'plaats' => ['value' => 'https://wildfire.example/gemeente/hechtel-eksel'],
            'gemeente' => ['value' => 'Hechtel-Eksel'],
            'provincie' => ['value' => 'https://wildfire.example/provincie/limburg'],
            'provincieNaam' => ['value' => 'Limburg'],
            'gewest' => ['value' => 'flanders'],
            'wikidata' => ['value' => 'http://www.wikidata.org/entity/Q819164'],
            'vegetatie' => ['value' => 'https://wildfire.example/vegetatie/heide'],
            'vegetatieNaam' => ['value' => 'Heide'],
        ]]]])
        ->push(['results' => ['bindings' => [
            ['oorzaak' => ['value' => 'https://wildfire.example/oorzaak/sigaret'], 'begrip' => ['value' => 'https://wildfire.example/oorzaak/sigaret'], 'label' => ['value' => 'Sigaret'], 'taal' => ['value' => 'nl']],
            ['oorzaak' => ['value' => 'https://wildfire.example/oorzaak/sigaret'], 'begrip' => ['value' => 'https://wildfire.example/oorzaak/onvoorzichtigheid'], 'label' => ['value' => 'Onvoorzichtigheid'], 'taal' => ['value' => 'nl']],
        ]]])
        ->push(['results' => ['bindings' => [[
            'bron' => ['value' => 'https://blog.example/heidebrand'],
            'titel' => ['value' => 'Heidebrand in Hechtel-Eksel'],
            'datum' => ['value' => '2026-12-10T10:00:00+01:00'],
        ]]]]);

    $this->getJson('/api/v1/fire-cases/42')
        ->assertOk()
        ->assertJsonPath('data.case_code', 'WF000042')
        ->assertJsonPath('data.status', 'registered')
        ->assertJsonPath('data.municipality.province.name', 'Limburg')
        ->assertJsonPath('data.uri', 'https://wildfire.example/brand/WF000042')
        ->assertJsonPath('data.location.coordinates', [5.34369, 51.12981])
        ->assertJsonPath('data.municipality.wikidata', 'http://www.wikidata.org/entity/Q819164')
        ->assertJsonPath('data.vegetation', ['id' => 'heide', 'name' => 'Heide'])
        ->assertJsonPath('data.cause.label_nl', 'Sigaret')
        ->assertJsonPath('data.cause.parent.label_nl', 'Onvoorzichtigheid')
        ->assertJsonPath('data.mentions.0.source', 'https://blog.example/heidebrand')
        ->assertJsonPath('data.mentions.0.title', 'Heidebrand in Hechtel-Eksel')
        // De lege velden uit het teamproject zijn weg.
        ->assertJsonMissingPath('data.assessment')
        ->assertJsonMissingPath('data.characteristics');
});

it('says that an unknown fire does not exist', function () {
    fakeSparql();

    $this->getJson('/api/v1/fire-cases/999')->assertNotFound();
});

it('gives the lists for the filters', function () {
    fakeSparql([
        'gemeente' => 'https://wildfire.example/gemeente/genk',
        'naam' => 'Genk',
        'provincie' => 'https://wildfire.example/provincie/limburg',
        'gewest' => 'flanders',
    ]);

    $this->getJson('/api/v1/lookups/municipalities')
        ->assertOk()
        ->assertExactJson(['data' => [
            ['id' => 'genk', 'name' => 'Genk', 'region' => 'flanders', 'province_id' => 'limburg'],
        ]]);
});

it('says when the data cannot be reached', function () {
    Http::fake(['*' => Http::response('kapot', 500)]);

    $this->getJson('/api/v1/lookups/provinces')->assertStatus(503);
});

it('gives the graph of one fire as JSON-LD, with the query', function () {
    $graph = [[
        '@id' => 'https://wildfire.example/brand/WF000042',
        'https://schema.org/location' => [['@id' => 'https://wildfire.example/gemeente/genk']],
    ]];
    Http::fake(['*' => Http::response($graph)]);

    $this->getJson('/api/v1/fire-cases/42/graph')
        ->assertOk()
        ->assertJsonPath('graph.0.@id', 'https://wildfire.example/brand/WF000042')
        ->assertJsonPath('query', fn (string $query) => str_contains($query, 'CONSTRUCT'));

    Http::assertSent(fn (Request $request) => $request->hasHeader('Accept', 'application/ld+json')
        && str_contains($request['query'], '"WF000042"'));
});

it('says that the graph of an unknown fire does not exist', function () {
    Http::fake(['*' => Http::response([])]);

    $this->getJson('/api/v1/fire-cases/999999/graph')
        ->assertNotFound()
        ->assertJsonPath('message', 'Deze brand bestaat niet.');
});
