<?php

use App\Services\MentionStore;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

require_once __DIR__.'/../Support/webmention.php';

// De job VerifyWebmention: de bron ophalen, de link controleren en de vermelding bewaren.

beforeEach(fn () => webmentionSetup($this));

it('accepts a mention when the source really links to the fire', function () {
    fakeWeb($this);

    expect(verify())->toBe(['status' => 'accepted', 'message' => 'De vermelding staat op de brandpagina.']);

    expect(patches())->toHaveCount(1)
        ->and(patches()[0])
        ->toContain('a schema:WebPage')
        ->toContain('schema:url <'.SOURCE.'>')
        ->toContain('schema:mentions brand:WF000042')
        ->toContain('schema:name "Heidebrand in Hechtel-Eksel"')
        ->toContain('schema:dateModified')
        // Zonder microformats is er enkel de titel.
        ->not->toContain('schema:author')
        ->not->toContain('schema:description')
        ->not->toContain('solid:deletes');

    Http::assertSent(fn (Request $request) => $request->url() === 'http://pod.test/wildfire/mentions.ttl');
});

it('stores what the h-entry tells: title, summary, date and author', function () {
    $this->source = <<<'HTML'
        <html><head><title>Blog van Jan</title></head><body>
        <article class="h-entry">
          <h1 class="p-name">Rook boven de heide</h1>
          <a class="p-author h-card" href="/over"><img class="u-photo" src="/jan.jpg" alt=""> Jan Peeters</a>
          <time class="dt-published" datetime="2026-12-09T18:00:00+01:00">gisteren</time>
          <div class="e-content"><p>Ik zag <b>rook</b> boven de heide, zie <a href="http://localhost:5180/brand/WF000042">de brand</a>.</p></div>
          <a class="u-url" href="/heidebrand#top">permalink</a>
        </article></body></html>
        HTML;
    fakeWeb($this);

    expect(verify()['status'])->toBe('accepted');

    $uri = 'https://wildfire.example/vermelding/'.app(MentionStore::class)->id(SOURCE, 'WF000042');

    expect(patches()[0])
        ->toContain('schema:name "Rook boven de heide"')
        ->toContain('schema:description "Ik zag rook boven de heide, zie de brand."')
        ->toContain('schema:datePublished "2026-12-09T18:00:00+01:00"^^xsd:dateTime')
        ->toContain('schema:sameAs <https://blog.example/heidebrand#top>')
        // De auteur heeft een eigen URI, geen blank node: die mag niet in een N3 Patch.
        ->toContain("<{$uri}> schema:author <{$uri}#auteur> .")
        ->toContain("<{$uri}#auteur> a schema:Person .")
        ->toContain("<{$uri}#auteur> schema:name \"Jan Peeters\" .")
        ->toContain("<{$uri}#auteur> schema:url <https://blog.example/over> .")
        ->toContain("<{$uri}#auteur> schema:image <https://blog.example/jan.jpg> .")
        ->not->toContain('_:b')
        ->not->toContain('<b>');
});

it('replaces the old data of a mention that is already there, instead of adding a second one', function () {
    $this->existing = [
        'titel' => 'Oude "titel"',
        'datum' => '2026-12-01T10:00:00+01:00',
        'fragment' => 'Oude samenvatting',
        'auteurNaam' => 'Jan',
        'auteurFoto' => 'https://blog.example/oud.jpg',
    ];
    fakeWeb($this);

    expect(verify()['status'])->toBe('accepted');

    [$deletes, $inserts] = explode('solid:inserts', patches()[0]);

    // Wat er stond, gaat letterlijk weg, ook de auteur die de bron nu niet meer noemt.
    expect($deletes)
        ->toContain('solid:deletes')
        ->toContain('schema:name "Oude \\"titel\\""')
        ->toContain('schema:dateModified "2026-12-01T10:00:00+01:00"^^xsd:dateTime')
        ->toContain('schema:description "Oude samenvatting"')
        ->toContain('#auteur> schema:name "Jan"')
        ->toContain('#auteur> schema:image <https://blog.example/oud.jpg>')
        // Wat de vermelding is en waar ze naar wijst, blijft staan.
        ->not->toContain('a schema:WebPage')
        ->not->toContain('schema:mentions');

    expect($inserts)
        ->toContain('schema:name "Heidebrand in Hechtel-Eksel"')
        ->not->toContain('schema:author')
        ->not->toContain('a schema:WebPage');

    expect(patches())->toHaveCount(1)->and(patches()[0])->not->toContain('solid:where');
});

it('refuses a source without a link to the fire', function () {
    $this->source = '<html><body><a href="http://localhost:5180/brand/WF000043">een andere brand</a> '.TARGET.'</body></html>';
    fakeWeb($this);

    expect(verify())->toBe(['status' => 'rejected', 'message' => 'De bron linkt niet naar de brand.']);
    expect(patches())->toBe([]);
});

it('accepts plain text that contains the address of the fire', function () {
    $this->source = 'Kijk eens naar '.TARGET.' op de kaart.';
    Http::fake(fn (Request $request) => fakeData($this, $request)
        ?? Http::response($this->source, 200, ['Content-Type' => 'text/plain']));

    expect(verify()['status'])->toBe('accepted');
    // Geen HTML, dus geen titel: dan is de naam van de site de titel.
    expect(patches()[0])->toContain('schema:name "blog.example"');
});

it('removes a mention when the source no longer links to the fire', function () {
    $this->existing = ['titel' => 'Heidebrand', 'datum' => '2026-12-01T10:00:00+01:00', 'auteurNaam' => 'Jan', 'auteurUrl' => 'https://blog.example/'];
    $this->source = '<html><body>De link is weg.</body></html>';
    fakeWeb($this);

    expect(verify())->toBe(['status' => 'removed', 'message' => 'De bron linkt niet meer naar de brand. De vermelding is verwijderd.']);

    expect(patches()[0])
        ->toContain('solid:deletes')
        ->toContain('a schema:WebPage')
        ->toContain('schema:mentions brand:WF000042')
        ->toContain('schema:name "Heidebrand"')
        // De auteur gaat mee weg.
        ->toContain('#auteur> a schema:Person')
        ->toContain('#auteur> schema:url <https://blog.example/>')
        ->not->toContain('solid:inserts');
});

it('removes a mention when the source is gone (410)', function () {
    $this->existing = ['titel' => 'Heidebrand', 'datum' => '2026-12-01T10:00:00+01:00'];
    fakeWeb($this, 410);

    expect(verify()['status'])->toBe('removed');
    expect(patches()[0])->toContain('solid:deletes')->not->toContain('solid:inserts');
});

it('keeps a mention when the source has a temporary problem', function () {
    $this->existing = ['titel' => 'Heidebrand', 'datum' => '2026-12-01T10:00:00+01:00'];
    fakeWeb($this, 503);

    expect(verify())->toBe(['status' => 'rejected', 'message' => 'De bron gaf status 503.']);
    expect(patches())->toBe([]);
});

it('never fetches an internal address (SSRF)', function (string $source) {
    fakeWeb($this);

    expect(verify($source))
        ->status->toBe('rejected')
        ->message->toContain('niet publiek');

    // De bron werd nooit opgehaald en er kwam niets in de pod.
    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), parse_url($source, PHP_URL_HOST)));
    expect(patches())->toBe([]);
})->with([
    'localhost' => ['http://127.0.0.1:3070/wildfire/fires.ttl'],
    'private network' => ['http://192.168.1.1/'],
    'cloud metadata' => ['http://169.254.169.254/latest/meta-data/'],
    'a name that points inside' => ['https://intern.example/'],
]);

it('checks every address again when the source redirects', function () {
    // De publieke bron stuurt door naar een intern adres.
    Http::fake(fn (Request $request) => fakeData($this, $request)
        ?? Http::response('', 302, ['Location' => 'https://intern.example/geheim']));

    expect(verify()['message'])->toContain('niet publiek');

    Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'intern.example'));
});

it('follows a redirect to a public address', function () {
    Http::fake(fn (Request $request) => fakeData($this, $request) ?? ($request->url() === SOURCE
        ? Http::response('', 301, ['Location' => '/nieuw'])
        : Http::response($this->source, 200, ['Content-Type' => 'text/html'])));

    expect(verify()['status'])->toBe('accepted');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://blog.example/nieuw');
});

it('gives up when the source keeps redirecting', function () {
    Http::fake(fn (Request $request) => fakeData($this, $request)
        ?? Http::response('', 302, ['Location' => 'https://blog.example/rondje']));

    expect(verify()['message'])->toContain('stuurt te vaak door');
    expect(patches())->toBe([]);
});

it('refuses a name that does not exist', function () {
    fakeWeb($this);

    expect(verify('https://nergens.example/'))
        ->status->toBe('rejected')
        ->message->toContain('bestaat niet');
});

it('stops a download that grows too big, and says so', function () {
    Http::fake(function (Request $request) {
        // Zo verpakt Guzzle het als de progress-functie de download afbreekt.
        return fakeData($this, $request)
            ?? throw new ConnectionException('An error was encountered during the progress event', 0, new RuntimeException('De bron is te groot.'));
    });

    expect(verify()['message'])->toContain('De bron is te groot.');
    expect(patches())->toBe([]);
});

it('refuses a body that is bigger than the limit', function () {
    $this->source = str_repeat('a', 1_000_001);
    fakeWeb($this);

    expect(verify()['message'])->toContain('De bron is te groot.');
});

it('says when the source does not answer', function () {
    Http::fake(fn (Request $request) => fakeData($this, $request)
        ?? throw new ConnectionException('cURL error 28: Operation timed out'));

    expect(verify())->toBe(['status' => 'rejected', 'message' => 'De bron kon niet opgehaald worden. De bron antwoordt niet.']);
});
