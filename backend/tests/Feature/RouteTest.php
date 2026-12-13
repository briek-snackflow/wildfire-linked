<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'wildfire.sparql_endpoint' => 'http://sparql.test/sparql',
        'wildfire.osrm_url' => 'http://osrm.test',
    ]);
});

// Comunica (de brand en drie posten) en OSRM nadoen.
function fakeRouting(bool $osrmWorks = true): void
{
    Http::fake(function (Request $request) use ($osrmWorks) {
        $value = fn (array $row) => array_map(fn ($v) => ['value' => $v], $row);

        if (str_starts_with($request->url(), 'http://sparql.test/')) {
            if (str_contains($request['query'], 'schema:FireStation')) {
                return Http::response(['results' => ['bindings' => [
                    $value(['post' => 'https://wildfire.example/post/genk', 'naam' => 'Brandweerpost Genk', 'wkt' => 'POINT(5.5 50.965)']),
                    $value(['post' => 'https://wildfire.example/post/lommel', 'naam' => 'Brandweerpost Lommel', 'wkt' => 'POINT(5.313 51.23)']),
                    $value(['post' => 'https://wildfire.example/post/verweg', 'naam' => 'Brandweerpost Verweg', 'wkt' => 'POINT(2.6 51.07)']),
                ]]]);
            }

            $exists = ! str_contains($request['query'], '"WF999999"');

            return Http::response(['results' => ['bindings' => $exists ? [$value([
                'name' => 'Heidebrand', 'start' => '2021-04-04T18:35:00+02:00', 'ha' => '7.67', 'wkt' => 'POINT(5.34369 51.12981)',
                'plaats' => 'x', 'gemeente' => 'Hechtel-Eksel', 'gewest' => 'vlaanderen',
            ])] : []]]);
        }

        if (! $osrmWorks) {
            return Http::response(['code' => 'NoRoute', 'message' => 'Impossible route'], 400);
        }

        if (str_starts_with($request->url(), 'http://osrm.test/table/')) {
            // Genk 25 min, Lommel 19 min, Verweg zonder weg (null).
            return Http::response(['code' => 'Ok', 'durations' => [[1500], [1140], [null]], 'distances' => [[21000], [16234], [null]]]);
        }

        return Http::response(['code' => 'Ok', 'routes' => [[
            'duration' => 1140.4, 'distance' => 16234.1,
            'geometry' => ['type' => 'LineString', 'coordinates' => [[5.313, 51.23], [5.34369, 51.12981]]],
        ]]]);
    });
}

it('finds the fastest station with the table service and gives its route', function () {
    fakeRouting();

    $this->getJson('/api/v1/fire-cases/42/route')
        ->assertOk()
        ->assertJsonPath('station.name', 'Brandweerpost Lommel')
        ->assertJsonPath('station.coordinates', [5.313, 51.23])
        ->assertJsonPath('route.duration', 1140.4)
        ->assertJsonPath('route.geometry.type', 'LineString')
        ->assertJsonPath('candidates.0.name', 'Brandweerpost Lommel')
        ->assertJsonPath('candidates.1.name', 'Brandweerpost Genk')
        ->assertJsonPath('candidates.2.duration', null);
});

it('asks the table from every station to the fire in one request', function () {
    fakeRouting();

    $this->getJson('/api/v1/fire-cases/42/route')->assertOk();

    // De brand eerst (index 0), dan de posten. sources = de posten, destinations = de brand.
    Http::assertSent(fn (Request $request) => $request->url() === 'http://osrm.test/table/v1/driving/5.34369,51.12981;5.50000,50.96500;5.31300,51.23000;2.60000,51.07000?sources=1;2;3&destinations=0&annotations=duration,distance');
    Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'http://osrm.test/route/v1/driving/5.31300,51.23000;5.34369,51.12981?'));
});

it('keeps a route, so OSRM is asked only once', function () {
    fakeRouting();

    $this->getJson('/api/v1/fire-cases/42/route')->assertOk();
    $this->getJson('/api/v1/fire-cases/42/route')->assertOk();

    expect(Http::recorded(fn (Request $request) => str_starts_with($request->url(), 'http://osrm.test/'))->count())->toBe(2);
});

it('says that an unknown fire does not exist, without asking OSRM', function () {
    fakeRouting();

    $this->getJson('/api/v1/fire-cases/999999/route')->assertNotFound();
    Http::assertNotSent(fn (Request $request) => str_starts_with($request->url(), 'http://osrm.test/'));
});

it('says when OSRM does not answer', function () {
    fakeRouting(osrmWorks: false);

    $this->getJson('/api/v1/fire-cases/42/route')
        ->assertStatus(503)
        ->assertJsonPath('message', 'De route kon niet berekend worden. OSRM antwoordt nu niet.');
});
