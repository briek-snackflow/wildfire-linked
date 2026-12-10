<?php

use App\Events\FireAdded;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->feeds = storage_path('framework/testing/feeds');
    File::deleteDirectory($this->feeds);
    config([
        'wildfire.feed_path' => $this->feeds,
        'wildfire.pod_url' => 'http://solid:3070/wildfire/',
        'wildfire.pod_host' => 'localhost:3070',
    ]);
});

afterEach(function () {
    File::deleteDirectory($this->feeds);
});

// Eén rij zoals de feed-query ze geeft.
function feedRow(string $code = 'WF000201'): array
{
    return [
        'code' => $code,
        'name' => 'Heidebrand Genk',
        'start' => '2026-07-14T15:30:00+02:00',
        'ha' => '2.50',
        'gemeente' => 'Genk',
        'vegetatie' => 'Heide',
        'oorzaak' => 'Kampvuur of barbecue',
    ];
}

/**
 * De pod en Comunica nadoen. Een PATCH lukt altijd, en elke SPARQL-query krijgt rijen terug die passen bij
 * wat ze vraagt: de oorzaken, de hoogste code of de branden voor een feed.
 */
function fakePod(): void
{
    $sparql = fn (array $rows) => Http::response(['results' => ['bindings' => array_map(
        fn (array $row) => array_map(fn (string $value) => ['type' => 'literal', 'value' => $value], $row),
        $rows,
    )]]);

    Http::fake(function (Request $request) use ($sparql) {
        if ($request->method() === 'PATCH') {
            return Http::response('', 205);
        }

        $query = $request['query'];

        return match (true) {
            str_contains($query, '?oorzaak ?label ?breder') => $sparql([
                ['oorzaak' => 'https://wildfire.example/oorzaak/kampvuur', 'label' => 'Kampvuur of barbecue'],
                ['oorzaak' => 'https://wildfire.example/oorzaak/onbekend', 'label' => 'Onbekend'],
            ]),
            str_contains($query, 'ORDER BY DESC(?code)') => $sparql([['code' => 'WF000200']]),
            default => $sparql([feedRow()]),
        };
    });
}

it('lists every feed for the feeds page', function () {
    $this->getJson('/api/v1/feeds')
        ->assertOk()
        ->assertJsonCount(1 + count(config('wildfire.provinces')) + count(config('wildfire.vegetations')), 'data')
        ->assertJsonPath('data.0', ['group' => 'alle', 'title' => 'Alle natuurbranden', 'url' => '/feeds/alle.xml'])
        ->assertJsonFragment(['url' => '/feeds/provincie/limburg.xml'])
        ->assertJsonFragment(['url' => '/feeds/vegetatie/heide.xml']);
});

it('writes every feed as RSS 2.0', function () {
    fakePod();

    $this->artisan('wildfire:feeds')->assertSuccessful();

    $rss = simplexml_load_file("{$this->feeds}/provincie/limburg.xml");

    expect(File::exists("{$this->feeds}/alle.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/vegetatie/heide.xml"))->toBeTrue()
        ->and((string) $rss['version'])->toBe('2.0')
        ->and((string) $rss->channel->title)->toBe('Natuurbranden in Limburg | Wildfire Cases Linked')
        ->and((string) $rss->channel->item->title)->toBe('Heidebrand Genk (WF000201)')
        ->and((string) $rss->channel->item->link)->toBe('http://localhost:5180/brand/WF000201')
        ->and((string) $rss->channel->item->guid)->toBe('https://wildfire.example/brand/WF000201')
        ->and((string) $rss->channel->item->pubDate)->toBe('Tue, 14 Jul 2026 15:30:00 +0200');

    // De query voor de feed van Limburg filtert op Limburg.
    Http::assertSent(fn (Request $request) => str_contains($request['query'] ?? '', 'provincie:limburg'));
});

it('adds a fire to the pod with an N3 Patch', function () {
    fakePod();

    $this->artisan('wildfire:add', ['municipality' => 'genk', '--vegetation' => 'heide', '--cause' => 'kampvuur', '--area' => '2.5'])
        ->expectsOutputToContain('WF000201 (Heidebrand Genk) staat in de pod.')
        ->assertSuccessful();

    Http::assertSent(function (Request $request) {
        $body = $request->body();

        return $request->method() === 'PATCH'
            && $request->url() === 'http://solid:3070/wildfire/fires.ttl'
            && $request->header('Host') === ['localhost:3070']
            && $request->header('Content-Type') === ['text/n3']
            && str_contains($body, 'a solid:InsertDeletePatch')
            && str_contains($body, 'brand:WF000201 a wf:Wildfire')
            && str_contains($body, 'wf:vegetation vegetatie:heide ;')
            && str_contains($body, 'wf:cause oorzaak:kampvuur ;')
            && str_contains($body, 'geo:hasGeometry geometrie:WF000201 ;')
            && str_contains($body, 'prov:wasGeneratedBy <https://wildfire.example/run/add-WF000201>')
            // Een patch mag geen blank nodes hebben.
            && ! str_contains($body, '[');
    });
});

it('tells that a fire was added, with its municipality and vegetation', function () {
    fakePod();
    Event::fake([FireAdded::class]);

    $this->artisan('wildfire:add', ['municipality' => 'genk', '--vegetation' => 'heide'])->assertSuccessful();

    Event::assertDispatched(FireAdded::class, fn (FireAdded $event) => $event->code === 'WF000201'
        && $event->municipality === 'genk'
        && $event->vegetation === 'heide');
});

it('rewrites only the feeds where the new fire belongs', function () {
    fakePod();

    $this->artisan('wildfire:add', ['municipality' => 'genk', '--vegetation' => 'heide'])->assertSuccessful();

    expect(File::exists("{$this->feeds}/alle.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/provincie/limburg.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/vegetatie/heide.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/provincie/antwerpen.xml"))->toBeFalse()
        ->and(File::exists("{$this->feeds}/vegetatie/bos.xml"))->toBeFalse();
});

it('writes no province feed for a fire in Brussels', function () {
    fakePod();

    $this->artisan('wildfire:add', ['municipality' => 'watermaal-bosvoorde'])->assertSuccessful();

    expect(File::files("{$this->feeds}"))->toHaveCount(1)
        ->and(File::exists("{$this->feeds}/vegetatie/bos.xml"))->toBeTrue()
        ->and(File::isDirectory("{$this->feeds}/provincie"))->toBeFalse();
});

it('refuses what does not exist, and then writes nothing to the pod', function (array $arguments, string $error) {
    fakePod();

    $this->artisan('wildfire:add', $arguments)
        ->expectsOutputToContain($error)
        ->assertFailed();

    Http::assertNotSent(fn (Request $request) => $request->method() === 'PATCH');
})->with([
    'municipality' => [['municipality' => 'atlantis'], 'De gemeente atlantis bestaat niet'],
    'vegetation' => [['municipality' => 'genk', '--vegetation' => 'gras'], 'vegetation'],
    'cause' => [['municipality' => 'genk', '--cause' => 'draak'], 'cause'],
    'outside Belgium' => [['municipality' => 'genk', '--lon' => '12'], 'lon'],
]);
