<?php

use App\Events\FireAdded;
use App\Listeners\SendWebmentions;
use App\Services\WebmentionSender;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

require_once __DIR__.'/../Support/webmention.php';

// Webmentions versturen: het endpoint van de andere site zoeken en er een POST naartoe sturen.
// De gevallen voor het zoeken volgen de tests van https://webmention.rocks (discovery 1 tot 23).

const PAGE = 'https://doel.example/test/1';

beforeEach(fn () => webmentionSetup($this));

// Een POST naar een andere site. Een SPARQL-query is ook een POST, die telt hier niet mee.
function isOutgoingPost(Request $request): bool
{
    return $request->method() === 'POST' && ! str_starts_with($request->url(), 'http://sparql.test/');
}

// De pod en Comunica voor wildfire:add, en één pagina die een endpoint in haar Link-header heeft.
function fakeAddFire(): void
{
    Http::fake(function (Request $request) {
        if ($request->method() === 'PATCH') {
            return Http::response('', 205);
        }
        if (isOutgoingPost($request)) {
            return Http::response('', 202);
        }
        if ($request->url() === PAGE) {
            return Http::response('', 200, ['Link' => '</webmention>; rel=webmention']);
        }

        $query = $request['query'];

        return match (true) {
            str_contains($query, '?oorzaak ?label ?breder') => sparqlRows([['oorzaak' => 'https://wildfire.example/oorzaak/onbekend', 'label' => 'Onbekend']]),
            str_contains($query, 'ORDER BY DESC(?code)') => sparqlRows([['code' => 'WF000200']]),
            str_contains($query, 'schema:subjectOf') => sparqlRows([['link' => PAGE]]),
            default => sparqlRows([]),
        };
    });
}

// Eén pagina op een andere site nadoen, met haar headers en haar HTML. Een POST krijgt 202.
function fakePage($test, array $headers, string $html, string $url = PAGE): void
{
    Http::fake(fn (Request $request) => fakeData($test, $request) ?? match (true) {
        isOutgoingPost($request) => Http::response('', 202),
        $request->url() === $url => Http::response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8', ...$headers]),
        default => Http::response('', 404),
    });
}

it('finds the endpoint the way the standard says', function (array $headers, string $html, ?string $endpoint) {
    fakePage($this, $headers, "<html><head><title>Test</title></head><body>{$html}</body></html>");

    expect(app(WebmentionSender::class)->discover(PAGE))->toBe($endpoint);
})->with([
    '1 Link header, relative' => [['Link' => '</test/1/webmention>; rel=webmention'], '', 'https://doel.example/test/1/webmention'],
    '2 Link header, absolute' => [['Link' => '<https://doel.example/test/2/webmention>; rel=webmention'], '', 'https://doel.example/test/2/webmention'],
    '3 link element, relative' => [[], '<link rel="webmention" href="/test/3/webmention">', 'https://doel.example/test/3/webmention'],
    '4 link element, absolute' => [[], '<link rel="webmention" href="https://doel.example/test/4/webmention">', 'https://doel.example/test/4/webmention'],
    '5 a element, relative' => [[], '<a rel="webmention" href="/test/5/webmention">endpoint</a>', 'https://doel.example/test/5/webmention'],
    '6 a element, absolute' => [[], '<a rel="webmention" href="https://doel.example/test/6/webmention">endpoint</a>', 'https://doel.example/test/6/webmention'],
    '7 header name in strange case' => [['LinK' => '<https://doel.example/test/7/webmention>; rel=webmention'], '', 'https://doel.example/test/7/webmention'],
    '8 quoted rel in the header' => [['Link' => '<https://doel.example/test/8/webmention>; rel="webmention"'], '', 'https://doel.example/test/8/webmention'],
    '9 several rel values on a link element' => [[], '<link rel="webmention somethingelse" href="https://doel.example/test/9/webmention">', 'https://doel.example/test/9/webmention'],
    '10 several rel values in the header' => [['Link' => '<https://doel.example/test/10/webmention>; rel="webmention somethingelse"'], '', 'https://doel.example/test/10/webmention'],
    '11 header, link and a: the header wins' => [
        ['Link' => '<https://doel.example/test/11/webmention>; rel=webmention'],
        '<link rel="webmention" href="/test/11/fout-link"><a rel="webmention" href="/test/11/fout-a">x</a>',
        'https://doel.example/test/11/webmention',
    ],
    '12 rel=not-webmention does not count' => [
        [],
        '<link rel="not-webmention" href="/test/12/fout"><link rel="webmention" href="/test/12/webmention">',
        'https://doel.example/test/12/webmention',
    ],
    '13 an endpoint in an HTML comment does not count' => [
        [],
        '<!-- <a href="/test/13/fout" rel="webmention">x</a> --><a href="/test/13/webmention" rel="webmention">x</a>',
        'https://doel.example/test/13/webmention',
    ],
    '14 an endpoint in escaped HTML does not count' => [
        [],
        '<code>&lt;a href="/test/14/fout" rel="webmention"&gt;&lt;/a&gt;</code><a href="/test/14/webmention" rel="webmention">x</a>',
        'https://doel.example/test/14/webmention',
    ],
    '15 an empty href is the page itself' => [[], '<link rel="webmention" href="">', PAGE],
    '16 a before link: the first in the document wins' => [
        [],
        '<a rel="webmention" href="/test/16/webmention">x</a><link rel="webmention" href="/test/16/fout">',
        'https://doel.example/test/16/webmention',
    ],
    '17 link before a: the first in the document wins' => [
        [],
        '<link rel="webmention" href="/test/17/webmention"><a rel="webmention" href="/test/17/fout">x</a>',
        'https://doel.example/test/17/webmention',
    ],
    '18 several Link headers' => [
        ['Link' => ['<https://doel.example/test/18/other>; rel="other"', '<https://doel.example/test/18/webmention>; rel="webmention"']],
        '',
        'https://doel.example/test/18/webmention',
    ],
    '19 one Link header with several links' => [
        ['Link' => '<https://doel.example/test/19/other>; rel="other", <https://doel.example/test/19/webmention>; rel="webmention"'],
        '',
        'https://doel.example/test/19/webmention',
    ],
    '20 a link element without href is skipped' => [
        [],
        '<link rel="webmention"><a rel="webmention" href="/test/20/webmention">x</a>',
        'https://doel.example/test/20/webmention',
    ],
    '21 the query string stays' => [[], '<link rel="webmention" href="/test/21/webmention?query=yes">', 'https://doel.example/test/21/webmention?query=yes'],
    '22 relative to the path of the page' => [[], '<link rel="webmention" href="22/webmention">', 'https://doel.example/test/22/webmention'],
    'rel in capitals, other parameters and a comma in the address' => [
        ['Link' => '<https://doel.example/a,b>; title="x, y"; REL="WebMention"'],
        '',
        'https://doel.example/a,b',
    ],
    'a rel that only looks like it in the header' => [['Link' => '</fout>; rel="not-webmention", </fout2>; rel="webmention-x"'], '', null],
    'no endpoint at all' => [[], '<a href="/gewoon">een gewone link</a>', null],
    'not http' => [[], '<a rel="webmention" href="mailto:jan@doel.example">x</a>', null],
]);

it('resolves a relative endpoint against the address after the redirect (23)', function () {
    Http::fake(fn (Request $request) => fakeData($this, $request) ?? match ($request->url()) {
        'https://doel.example/test/23/page' => Http::response('', 302, ['Location' => '/test/23/page/redirect/abc']),
        'https://doel.example/test/23/page/redirect/abc' => Http::response('', 200, ['Link' => '<webmention-endpoint/xyz>; rel=webmention']),
        default => Http::response('', 404),
    });

    expect(app(WebmentionSender::class)->discover('https://doel.example/test/23/page'))
        ->toBe('https://doel.example/test/23/page/redirect/webmention-endpoint/xyz');
});

it('does not read HTML rules in a page that is no HTML', function () {
    Http::fake(fn (Request $request) => Http::response('<link rel="webmention" href="/fout">', 200, ['Content-Type' => 'text/plain']));

    expect(app(WebmentionSender::class)->discover(PAGE))->toBeNull();
});

it('posts source and target to the endpoint of every link', function () {
    $this->links = [PAGE, 'https://zonder.example/artikel'];
    fakePage($this, [], '<link rel="webmention" href="/webmention?site=doel">');

    $results = app(WebmentionSender::class)->send('WF000201');

    expect($results)->toBe([
        ['target' => PAGE, 'endpoint' => 'https://doel.example/webmention?site=doel', 'sent' => true, 'message' => 'Het endpoint antwoordde 202.'],
        ['target' => 'https://zonder.example/artikel', 'endpoint' => null, 'sent' => false, 'message' => 'De pagina heeft geen Webmention-endpoint.'],
    ]);

    Http::assertSentCount(4); // de links opvragen, twee pagina's ophalen, één POST

    Http::assertSent(fn (Request $request) => $request->method() === 'POST'
        && $request->url() === 'https://doel.example/webmention?site=doel'
        && $request->hasHeader('Content-Type', 'application/x-www-form-urlencoded')
        && $request->body() === 'source='.urlencode('http://localhost:5180/brand/WF000201').'&target='.urlencode(PAGE));
});

it('never posts to an internal endpoint (SSRF)', function (string $endpoint) {
    $this->links = [PAGE];
    fakePage($this, ['Link' => "<{$endpoint}>; rel=webmention"], '');

    $results = app(WebmentionSender::class)->send('WF000201');

    expect($results[0])
        ->sent->toBeFalse()
        ->message->toContain('niet publiek');

    Http::assertNotSent(fn (Request $request) => isOutgoingPost($request));
})->with([
    'the pod' => ['http://127.0.0.1:3070/wildfire/fires.ttl'],
    'a name that points inside' => ['https://intern.example/webmention'],
    'private network' => ['http://192.168.1.1/webmention'],
]);

it('never fetches a link that points inside (SSRF)', function () {
    $this->links = ['https://intern.example/artikel'];
    fakePage($this, [], '');

    expect(app(WebmentionSender::class)->send('WF000201')[0]['message'])->toContain('niet publiek');

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'intern.example'));
});

it('reports an endpoint that refuses, and goes on with the next link', function () {
    $this->links = ['https://kapot.example/artikel', PAGE];

    Http::fake(fn (Request $request) => fakeData($this, $request) ?? match (true) {
        str_contains($request->url(), 'kapot.example') => throw new ConnectionException('cURL error 28'),
        isOutgoingPost($request) => Http::response('source not found', 400),
        default => Http::response('', 200, ['Link' => '</webmention>; rel=webmention']),
    });
    Log::spy();

    $results = app(WebmentionSender::class)->send('WF000201');

    expect($results[0])->toMatchArray(['sent' => false, 'message' => 'De bron antwoordt niet.'])
        ->and($results[1])->toMatchArray(['endpoint' => 'https://doel.example/webmention', 'sent' => false, 'message' => 'Het endpoint weigerde met status 400.']);

    Log::shouldHaveReceived('warning')->twice();
});

it('only looks for the endpoint with --dry-run', function () {
    $this->links = [PAGE];
    fakePage($this, ['Link' => '</webmention>; rel=webmention'], '');

    $this->artisan('wildfire:send-webmentions', ['code' => 'WF000201', '--dry-run' => true])
        ->expectsOutputToContain('endpoint: https://doel.example/webmention')
        ->expectsOutputToContain('niets verstuurd')
        ->assertSuccessful();

    Http::assertNotSent(fn (Request $request) => isOutgoingPost($request));
});

it('sends again for one fire with the command', function () {
    $this->links = [PAGE];
    fakePage($this, ['Link' => '</webmention>; rel=webmention'], '');

    $this->artisan('wildfire:send-webmentions', ['code' => 'WF000201'])
        ->expectsOutputToContain('Het endpoint antwoordde 202.')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request->url() === 'https://doel.example/webmention');
});

it('says so when the fire has no links, and refuses a strange code', function () {
    fakePage($this, [], '');

    $this->artisan('wildfire:send-webmentions', ['code' => 'WF000201'])
        ->expectsOutputToContain('heeft geen links')
        ->assertSuccessful();

    $this->artisan('wildfire:send-webmentions', ['code' => 'genk'])->assertFailed();
});

it('sends the Webmentions when a fire is added', function () {
    fakeAddFire();

    // Het echte event: Laravel vindt de listener SendWebmentions zelf.
    FireAdded::dispatch('WF000201', 'genk', 'heide');

    Http::assertSent(fn (Request $request) => isOutgoingPost($request)
        && $request->url() === 'https://doel.example/webmention'
        && str_contains($request->body(), urlencode('http://localhost:5180/brand/WF000201')));
});

it('never lets a failing site break adding a fire', function () {
    // Comunica antwoordt niet op de vraag naar de links: de listener vangt het op en schrijft het in de log.
    Http::fake(fn (Request $request) => str_contains($request['query'] ?? '', 'schema:subjectOf')
        ? Http::response('kapot', 500)
        : sparqlRows([]));
    Log::spy();

    app(SendWebmentions::class)->handle(new FireAdded('WF000201', 'genk', 'heide'));

    Log::shouldHaveReceived('warning')->once();
});

it('stores the links of a new fire as schema:subjectOf and sends a Webmention to each', function () {
    fakeAddFire();

    $this->artisan('wildfire:add', ['municipality' => 'genk', '--link' => [PAGE, 'https://krant.example/artikel?id=7']])
        ->expectsOutputToContain('staat in de pod')
        ->expectsOutputToContain('Naar elke link is een Webmention geprobeerd')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request) => $request->method() === 'PATCH'
        && str_contains($request->body(), 'schema:subjectOf <'.PAGE.'> ;')
        && str_contains($request->body(), 'schema:subjectOf <https://krant.example/artikel?id=7> ;'));

    Http::assertSent(fn (Request $request) => isOutgoingPost($request) && $request->url() === 'https://doel.example/webmention');
});

it('refuses a link that is no clean web address', function (string $link) {
    fakeAddFire();

    $this->artisan('wildfire:add', ['municipality' => 'genk', '--link' => [$link]])
        ->expectsOutputToContain('Elke --link moet een geldige http- of https-URL zijn.')
        ->assertFailed();

    expect(patches())->toBe([]);
})->with([
    'no URL' => ['krant'],
    'not http' => ['ftp://krant.example/artikel'],
    'breaks out of the Turtle' => ['https://krant.example/> ; <x> <y> <z'],
]);
