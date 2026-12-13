<?php

use App\Events\FireAdded;
use App\Listeners\WriteFeeds;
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
        'wkt' => 'POINT(5.50123 50.96789)',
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
    $count = 1 + count(config('wildfire.provinces')) + 1 + count(config('wildfire.municipalities')) + count(config('wildfire.vegetations'));

    $this->getJson('/api/v1/feeds')
        ->assertOk()
        ->assertJsonCount($count, 'data')
        ->assertJsonPath('data.0', ['group' => 'alle', 'title' => 'Alle natuurbranden', 'name' => 'Alle natuurbranden', 'area' => null, 'url' => '/feeds/alle.xml'])
        ->assertJsonFragment(['url' => '/feeds/provincie/limburg.xml'])
        // Brussel is een gewest zonder provincie, maar staat tussen de provincies: samen elf.
        ->assertJsonFragment(['group' => 'provincie', 'title' => 'Natuurbranden in Brussel', 'name' => 'Brussel', 'area' => null, 'url' => '/feeds/gewest/brussel.xml'])
        ->assertJsonFragment(['group' => 'gemeente', 'title' => 'Natuurbranden in Genk', 'name' => 'Genk', 'area' => 'Limburg', 'url' => '/feeds/gemeente/genk.xml'])
        ->assertJsonFragment(['name' => 'Watermaal-Bosvoorde', 'area' => 'Brussel'])
        ->assertJsonFragment(['url' => '/feeds/vegetatie/heide.xml']);
});

it('writes every feed as RSS 2.0', function () {
    fakePod();

    $this->artisan('wildfire:feeds')->assertSuccessful();

    $rss = simplexml_load_file("{$this->feeds}/provincie/limburg.xml");

    expect(File::exists("{$this->feeds}/alle.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/vegetatie/heide.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/gewest/brussel.xml"))->toBeTrue()
        ->and(File::files("{$this->feeds}/gemeente"))->toHaveCount(count(config('wildfire.municipalities')))
        ->and((string) $rss['version'])->toBe('2.0')
        ->and((string) $rss->channel->title)->toBe('Natuurbranden in Limburg | Wildfire Cases Linked')
        ->and((string) $rss->channel->item->title)->toBe('Heidebrand Genk (WF000201)')
        ->and((string) $rss->channel->item->link)->toBe('http://localhost:5180/brand/WF000201')
        ->and((string) $rss->channel->item->description)->toContain('Een brand in Genk van ongeveer 2,50 ha.')
        ->and((string) $rss->channel->item->guid)->toBe('https://wildfire.example/brand/WF000201')
        ->and((string) $rss->channel->item->guid['isPermaLink'])->toBe('false')
        ->and((string) $rss->channel->item->pubDate)->toBe('Tue, 14 Jul 2026 15:30:00 +0200')
        // De link naar de feed zelf, zoals de W3C-validator vraagt.
        ->and((string) $rss->channel->children('http://www.w3.org/2005/Atom')->link->attributes()['href'])
        ->toBe('http://localhost:5180/feeds/provincie/limburg.xml')
        // lastBuildDate is een datum volgens RFC 822.
        ->and(DateTimeImmutable::createFromFormat(DATE_RSS, (string) $rss->channel->lastBuildDate))->not->toBeFalse();

    // De query voor de feed van Limburg filtert op Limburg, die van Genk op Genk en die van Brussel op het gewest.
    Http::assertSent(fn (Request $request) => str_contains($request['query'] ?? '', 'provincie:limburg'));
    Http::assertSent(fn (Request $request) => str_contains($request['query'] ?? '', 'FILTER (?plaats = gem:genk)'));
    Http::assertSent(fn (Request $request) => str_contains($request['query'] ?? '', 'VALUES ?gewest { gewest:brussel }'));
});

it('puts a rounded location in every item, never the exact one', function () {
    fakePod();

    $this->artisan('wildfire:feeds')->assertSuccessful();

    $xml = File::get("{$this->feeds}/gemeente/genk.xml");
    $item = simplexml_load_string($xml)->channel->item;

    // Eerst de breedtegraad, dan de lengtegraad, op 2 cijfers na de komma (ongeveer 1 km).
    expect((string) $item->children('http://www.georss.org/georss')->point)->toBe('50.97 5.50')
        ->and($xml)->toContain('xmlns:georss="http://www.georss.org/georss"')
        ->and($xml)->not->toContain('5.50123')
        ->and($xml)->not->toContain('50.96789');
});

it('keeps a feed as it is when the same fires are in it', function () {
    fakePod();

    $this->artisan('wildfire:feeds')->assertSuccessful();
    touch("{$this->feeds}/alle.xml", 1000);
    clearstatcache();

    $this->artisan('wildfire:feeds')->assertSuccessful();
    clearstatcache();

    expect(filemtime("{$this->feeds}/alle.xml"))->toBe(1000);
});

it('serves a feed with an ETag and Last-Modified', function () {
    fakePod();
    $this->artisan('wildfire:feeds')->assertSuccessful();
    touch("{$this->feeds}/gemeente/genk.xml", strtotime('2026-07-14 12:00:00 UTC'));

    $response = $this->get('/feeds/gemeente/genk.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
        ->assertHeader('ETag', '"'.md5(File::get("{$this->feeds}/gemeente/genk.xml")).'"')
        ->assertHeader('Last-Modified', 'Tue, 14 Jul 2026 12:00:00 GMT')
        ->assertHeaderMissing('Set-Cookie');

    expect($response->headers->get('Cache-Control'))->toContain('public')->toContain('max-age=300')
        ->and($response->getContent())->toContain('<title>Natuurbranden in Genk | Wildfire Cases Linked</title>');
});

it('answers 304 when the reader already has the feed', function (array $headers) {
    fakePod();
    $this->artisan('wildfire:feeds')->assertSuccessful();
    touch("{$this->feeds}/alle.xml", strtotime('2026-07-14 12:00:00 UTC'));

    $headers = array_map(fn (string $value) => str_replace('{etag}', md5(File::get("{$this->feeds}/alle.xml")), $value), $headers);
    $response = $this->get('/feeds/alle.xml', $headers)->assertStatus(304);

    expect($response->getContent())->toBe('');
})->with([
    'If-None-Match' => [['If-None-Match' => '"{etag}"']],
    'If-Modified-Since' => [['If-Modified-Since' => 'Tue, 14 Jul 2026 12:00:00 GMT']],
    'If-Modified-Since, later' => [['If-Modified-Since' => 'Wed, 15 Jul 2026 08:00:00 GMT']],
]);

it('sends the feed again when it has changed', function (array $headers) {
    fakePod();
    $this->artisan('wildfire:feeds')->assertSuccessful();
    touch("{$this->feeds}/alle.xml", strtotime('2026-07-14 12:00:00 UTC'));

    $this->get('/feeds/alle.xml', $headers)->assertOk()->assertSee('Heidebrand Genk');
})->with([
    'another ETag' => [['If-None-Match' => '"oud"']],
    'an older date' => [['If-Modified-Since' => 'Mon, 13 Jul 2026 12:00:00 GMT']],
]);

it('answers 404 for a feed that does not exist', function (string $url) {
    fakePod();
    $this->artisan('wildfire:feeds')->assertSuccessful();
    // Een bestand naast de map met feeds. Dat mag niemand kunnen opvragen.
    File::put(dirname($this->feeds).'/geheim.xml', 'geheim');

    $this->get($url)->assertNotFound()->assertDontSee('geheim');

    File::delete(dirname($this->feeds).'/geheim.xml');
})->with([
    'unknown feed' => ['/feeds/provincie/atlantis.xml'],
    'not a feed' => ['/feeds/alle.txt'],
    'path traversal' => ['/feeds/../geheim.xml'],
    'encoded path traversal' => ['/feeds/..%2Fgeheim.xml'],
    'path traversal inside a known folder' => ['/feeds/provincie/../../geheim.xml'],
    'temporary file' => ['/feeds/alle.xml.tmp'],
]);

it('answers 404 when the feeds are not written yet', function () {
    $this->get('/feeds/alle.xml')->assertNotFound();
});

it('makes a custom feed from the filters in the URL', function () {
    fakePod();

    $response = $this->get('/feeds/eigen.xml?province=limburg&vegetation=heide&cause=menselijk&min_area=1.0')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')
        ->assertHeaderMissing('Set-Cookie');

    $rss = simplexml_load_string($response->getContent());

    expect((string) $rss->channel->title)->toBe('Eigen feed: Limburg, heide, oorzaak menselijk, vanaf 1 ha | Wildfire Cases Linked')
        // Het adres van de feed zelf, met de filters in een vaste volgorde.
        ->and((string) $rss->channel->children('http://www.w3.org/2005/Atom')->link->attributes()['href'])
        ->toBe('http://localhost:5180/feeds/eigen.xml?province=limburg&cause=menselijk&vegetation=heide&min_area=1')
        ->and((string) $rss->channel->item->link)->toBe('http://localhost:5180/brand/WF000201')
        ->and((string) $rss->channel->item->children('http://www.georss.org/georss')->point)->toBe('50.97 5.50')
        ->and($response->headers->get('ETag'))->toBe('"'.md5($response->getContent()).'"')
        ->and($response->headers->get('Last-Modified'))->not->toBeNull();

    Http::assertSent(function (Request $request) {
        $query = $request['query'] ?? '';

        return str_contains($query, 'provincie:limburg')
            && str_contains($query, 'wf:vegetation vegetatie:heide')
            && str_contains($query, 'skos:broader* oorzaak:menselijk')
            && str_contains($query, 'FILTER (?ha >= 1)');
    });
});

it('makes a custom feed for Brussels, which has no province', function () {
    fakePod();

    $this->get('/feeds/eigen.xml?region=brussels')->assertOk()->assertSee('Eigen feed: Brussel');

    Http::assertSent(fn (Request $request) => str_contains($request['query'] ?? '', 'VALUES ?gewest { gewest:brussel }'));
});

it('keeps a custom feed for a few minutes, whatever the order of the filters', function () {
    fakePod();

    $first = $this->get('/feeds/eigen.xml?province=limburg&min_area=1')->assertOk();
    $second = $this->get('/feeds/eigen.xml?min_area=1.00&province=limburg')->assertOk();

    expect($second->headers->get('ETag'))->toBe($first->headers->get('ETag'));

    // Eén SPARQL-query voor de twee: de tweede keer komt de feed uit de cache.
    Http::assertSentCount(1);

    // Andere filters zijn een andere feed.
    $this->get('/feeds/eigen.xml?province=antwerpen&min_area=1')->assertOk();
    Http::assertSentCount(2);
});

it('builds a custom feed again after a new fire, without waiting for the cache', function () {
    fakePod();

    $this->get('/feeds/eigen.xml?province=limburg')->assertOk();
    $this->get('/feeds/eigen.xml?province=limburg')->assertOk();
    Http::assertSentCount(1);

    app(WriteFeeds::class)->handle(new FireAdded('WF000201', 'genk', 'heide'));
    $sent = count(Http::recorded());

    $this->get('/feeds/eigen.xml?province=limburg')->assertOk();
    Http::assertSentCount($sent + 1);
});

it('answers 304 for a custom feed the reader already has', function () {
    fakePod();

    $first = $this->get('/feeds/eigen.xml?municipality=genk')->assertOk();

    $this->get('/feeds/eigen.xml?municipality=genk', ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);
    $this->get('/feeds/eigen.xml?municipality=genk', ['If-Modified-Since' => $first->headers->get('Last-Modified')])->assertStatus(304);
});

it('keeps the ETag of a custom feed when the same fires are in it after the cache expired', function () {
    fakePod();

    $first = $this->get('/feeds/eigen.xml?municipality=genk')->assertOk();

    $this->travel(10)->minutes();

    $this->get('/feeds/eigen.xml?municipality=genk', ['If-None-Match' => $first->headers->get('ETag')])->assertStatus(304);
    Http::assertSentCount(2);
});

it('refuses a custom feed with filters it does not know', function (string $query, string $error) {
    fakePod();

    $this->get("/feeds/eigen.xml?{$query}")
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee($error);

    Http::assertNothingSent();
})->with([
    'unknown key' => ['kleur=rood', 'Onbekende filter: kleur'],
    'unknown province' => ['province=atlantis', 'niet kan: province'],
    'unknown municipality' => ['municipality=atlantis', 'niet kan: municipality'],
    'unknown vegetation' => ['vegetation=gras', 'niet kan: vegetation'],
    'unknown region' => ['region=mars', 'niet kan: region'],
    'SPARQL in the cause' => ['cause='.urlencode('sigaret . ?s ?p ?o'), 'niet kan: cause'],
    'negative area' => ['min_area=-1', 'niet kan: min_area'],
    'area that is not a number' => ['min_area=veel', 'niet kan: min_area'],
    'huge area' => ['max_area=99999999', 'niet kan: max_area'],
    'a list instead of one value' => ['province[]=limburg', 'niet kan: province'],
]);

it('points from the data of a fire to the feeds of its municipality and province', function (string $place, array $feeds) {
    Http::fake(fn (Request $request) => str_contains($request['query'], 'CONSTRUCT')
        ? Http::response('<https://wildfire.example/brand/WF000042> a <https://wildfire.example/def#Wildfire> .')
        : Http::response(['results' => ['bindings' => [['plaats' => ['value' => "https://wildfire.example/gemeente/{$place}"]]]]]));

    $links = $this->get('/brand/WF000042', ['Accept' => 'text/turtle'])->assertOk()->headers->all('Link');

    expect($links)->toHaveCount(1 + count($feeds))
        ->and($links[0])->toContain('rel="webmention"');

    foreach ($feeds as $feed) {
        expect($links)->toContain("<http://localhost:5180/feeds/{$feed[0]}>; rel=\"alternate\"; type=\"application/rss+xml\"; title=\"{$feed[1]}\"");
    }
})->with([
    'a municipality in a province' => ['genk', [['provincie/limburg.xml', 'Natuurbranden in Limburg'], ['gemeente/genk.xml', 'Natuurbranden in Genk']]],
    'a municipality in Brussels' => ['watermaal-bosvoorde', [['gewest/brussel.xml', 'Natuurbranden in Brussel'], ['gemeente/watermaal-bosvoorde.xml', 'Natuurbranden in Watermaal-Bosvoorde']]],
]);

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
        ->and(File::exists("{$this->feeds}/gemeente/genk.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/vegetatie/heide.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/provincie/antwerpen.xml"))->toBeFalse()
        ->and(File::exists("{$this->feeds}/gemeente/lommel.xml"))->toBeFalse()
        ->and(File::isDirectory("{$this->feeds}/gewest"))->toBeFalse()
        ->and(File::exists("{$this->feeds}/vegetatie/bos.xml"))->toBeFalse();
});

it('writes the feed of Brussels, and no province feed, for a fire in Brussels', function () {
    fakePod();

    $this->artisan('wildfire:add', ['municipality' => 'watermaal-bosvoorde'])->assertSuccessful();

    expect(File::files("{$this->feeds}"))->toHaveCount(1)
        ->and(File::exists("{$this->feeds}/vegetatie/bos.xml"))->toBeTrue()
        ->and(File::exists("{$this->feeds}/gewest/brussel.xml"))->toBeTrue()
        ->and(File::files("{$this->feeds}/gemeente"))->toHaveCount(1)
        ->and(File::exists("{$this->feeds}/gemeente/watermaal-bosvoorde.xml"))->toBeTrue()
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
