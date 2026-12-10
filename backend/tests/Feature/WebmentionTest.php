<?php

use App\Services\HostResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

const TARGET = 'http://localhost:5180/brand/WF000042';
const SOURCE = 'https://blog.example/heidebrand';

beforeEach(function () {
    config([
        'wildfire.frontend_url' => 'http://localhost:5180',
        'wildfire.sparql_endpoint' => 'http://sparql.test/sparql',
        'wildfire.pod_url' => 'http://pod.test/wildfire/',
    ]);

    // De DNS nadoen. blog.example is publiek, intern.example wijst stiekem naar een intern adres.
    $this->app->instance(HostResolver::class, new class extends HostResolver
    {
        public function ips(string $host): array
        {
            return match ($host) {
                'intern.example' => ['10.0.0.5'],
                'nergens.example' => [],
                default => filter_var($host, FILTER_VALIDATE_IP) ? [$host] : ['93.184.216.34'],
            };
        }
    });

    $this->mentionExists = false;
    $this->source = '<html><head><title>Heidebrand in Hechtel-Eksel</title></head><body><a href="'.TARGET.'">de brand</a></body></html>';
});

// De pod, Comunica en de bron nadoen.
function fakeWeb($test, int $sourceStatus = 200): void
{
    Http::fake(function (Request $request) use ($test, $sourceStatus) {
        if (str_starts_with($request->url(), 'http://pod.test/')) {
            return Http::response('', 205);
        }

        if (str_starts_with($request->url(), 'http://sparql.test/')) {
            $query = $request['query'];
            $exists = str_contains($query, 'SELECT ?titel WHERE') ? $test->mentionExists : ! str_contains($query, '"WF999999"');

            return Http::response(['results' => ['bindings' => $exists ? [['x' => ['value' => 'ja']]] : []]]);
        }

        return Http::response($test->source, $sourceStatus, ['Content-Type' => 'text/html; charset=UTF-8']);
    });
}

function patches(): array
{
    return Http::recorded(fn (Request $request) => $request->method() === 'PATCH')->map(fn ($pair) => $pair[0]->body())->values()->all();
}

it('accepts a mention when the source really links to the fire', function () {
    fakeWeb($this);

    $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])
        ->assertOk()
        ->assertSee('de vermelding staat op de brandpagina');

    expect(patches())->toHaveCount(1)
        ->and(patches()[0])
        ->toContain('a schema:WebPage')
        ->toContain('schema:url <'.SOURCE.'>')
        ->toContain('schema:mentions brand:WF000042')
        ->toContain('schema:name "Heidebrand in Hechtel-Eksel"')
        ->not->toContain('solid:where');

    Http::assertSent(fn (Request $request) => $request->url() === 'http://pod.test/wildfire/mentions.ttl');
});

it('updates the title of a mention that is already there, instead of adding a second one', function () {
    $this->mentionExists = true;
    fakeWeb($this);

    $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])->assertOk();

    expect(patches()[0])
        ->toContain('solid:where')
        ->toContain('schema:name ?titel')
        ->not->toContain('a schema:WebPage');
});

it('refuses a source without a link to the fire', function () {
    $this->source = '<html><body><a href="http://localhost:5180/brand/WF000043">een andere brand</a> '.TARGET.'</body></html>';
    fakeWeb($this);

    $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])
        ->assertStatus(400)
        ->assertSee('linkt niet naar de brand');

    expect(patches())->toBe([]);
});

it('removes a mention when the source no longer links to the fire', function () {
    $this->mentionExists = true;
    $this->source = '<html><body>De link is weg.</body></html>';
    fakeWeb($this);

    $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])
        ->assertOk()
        ->assertSee('De vermelding is verwijderd');

    expect(patches()[0])->toContain('solid:deletes')->not->toContain('solid:inserts');
});

it('removes a mention when the source is gone (410)', function () {
    $this->mentionExists = true;
    fakeWeb($this, 410);

    $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])->assertOk();

    expect(patches()[0])->toContain('solid:deletes');
});

it('refuses what is not a fire on this site', function (array $data, string $reason) {
    fakeWeb($this);

    $this->post('/api/webmention', $data)
        ->assertStatus(400)
        ->assertSee($reason);

    expect(patches())->toBe([]);
})->with([
    'no source' => [['target' => TARGET], 'geldige'],
    'not http' => [['source' => 'ftp://blog.example/x', 'target' => TARGET], 'geldige'],
    'the same' => [['source' => TARGET, 'target' => TARGET], 'niet hetzelfde'],
    'other site' => [['source' => SOURCE, 'target' => 'https://andere.example/brand/WF000042'], 'geen brand op deze site'],
    'unknown fire' => [['source' => SOURCE, 'target' => 'http://localhost:5180/brand/WF999999'], 'bestaat niet'],
    'quote in the URL' => [['source' => 'https://blog.example/"> <x', 'target' => TARGET], 'geldige'],
]);

it('never fetches an internal address (SSRF)', function (string $source) {
    fakeWeb($this);

    $this->post('/api/webmention', ['source' => $source, 'target' => TARGET])
        ->assertStatus(400)
        ->assertSee('niet publiek');

    // Enkel de vraag of de brand bestaat ging de deur uit, de bron werd nooit opgehaald.
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), parse_url($source, PHP_URL_HOST)));
})->with([
    'localhost' => ['http://127.0.0.1:3070/wildfire/fires.ttl'],
    'private network' => ['http://192.168.1.1/'],
    'cloud metadata' => ['http://169.254.169.254/latest/meta-data/'],
    'a name that points inside' => ['https://intern.example/'],
]);

it('checks every address again when the source redirects', function () {
    Http::fake(function (Request $request) {
        if (str_starts_with($request->url(), 'http://sparql.test/')) {
            return Http::response(['results' => ['bindings' => [['x' => ['value' => 'ja']]]]]);
        }

        // De publieke bron stuurt door naar een intern adres.
        return Http::response('', 302, ['Location' => 'https://intern.example/geheim']);
    });

    $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])
        ->assertStatus(400)
        ->assertSee('niet publiek');

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'intern.example'));
});

it('refuses a name that does not exist', function () {
    fakeWeb($this);

    $this->post('/api/webmention', ['source' => 'https://nergens.example/', 'target' => TARGET])
        ->assertStatus(400)
        ->assertSee('bestaat niet');
});

it('stops a download that grows too big, and says so', function () {
    Http::fake(function (Request $request) {
        if (str_starts_with($request->url(), 'http://sparql.test/')) {
            return Http::response(['results' => ['bindings' => [['x' => ['value' => 'ja']]]]]);
        }

        // Zo verpakt Guzzle het als de progress-functie de download afbreekt.
        throw new ConnectionException('An error was encountered during the progress event', 0, new RuntimeException('De bron is te groot.'));
    });

    $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])
        ->assertStatus(400)
        ->assertSee('De bron is te groot.');
});

it('says when the source does not answer', function () {
    Http::fake(function (Request $request) {
        if (str_starts_with($request->url(), 'http://sparql.test/')) {
            return Http::response(['results' => ['bindings' => [['x' => ['value' => 'ja']]]]]);
        }

        throw new ConnectionException('cURL error 28: Operation timed out');
    });

    $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])
        ->assertStatus(400)
        ->assertSee('De bron antwoordt niet.');
});
