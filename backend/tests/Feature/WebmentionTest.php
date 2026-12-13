<?php

use App\Jobs\VerifyWebmention;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

require_once __DIR__.'/../Support/webmention.php';

// Het endpoint zelf: wat het meteen weigert, en dat de rest naar de wachtrij gaat.
// Wat de job daarna doet, staat in VerifyWebmentionTest.

beforeEach(fn () => webmentionSetup($this));

it('answers 202 and leaves the check to a job in the queue', function () {
    Queue::fake();
    fakeWeb($this);

    $response = $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])
        ->assertStatus(202)
        ->assertSee('wordt gecontroleerd');

    Queue::assertPushed(VerifyWebmention::class, fn (VerifyWebmention $job) => $job->source === SOURCE && $job->code === 'WF000042');

    // De bron is nog niet opgehaald en er staat nog niets in de pod: dat doet de job.
    Http::assertNotSent(fn (Request $request) => str_starts_with($request->url(), 'https://blog.example'));
    expect(patches())->toBe([]);

    // De Location-header wijst naar het adres waar je het resultaat kan volgen.
    $status = $response->headers->get('Location');
    expect($status)->toMatch('#^http://localhost:5180/api/webmention/[0-9a-f]{16}$#');

    $this->get(parse_url($status, PHP_URL_PATH))->assertOk()->assertSee('pending');
});

it('shows the result at the status address once the job ran', function () {
    // QUEUE_CONNECTION=sync, zoals in .env: de job loopt meteen.
    fakeWeb($this);

    $response = $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])->assertStatus(202);

    $this->get(parse_url($response->headers->get('Location'), PHP_URL_PATH))
        ->assertOk()
        ->assertSee('accepted: De vermelding staat op de brandpagina.');

    expect(patches())->toHaveCount(1);
});

it('tells why at the status address when the source does not link to the fire', function () {
    $this->source = '<html><body>Geen link.</body></html>';
    fakeWeb($this);

    $response = $this->post('/api/webmention', ['source' => SOURCE, 'target' => TARGET])->assertStatus(202);

    $this->get(parse_url($response->headers->get('Location'), PHP_URL_PATH))
        ->assertOk()
        ->assertSee('rejected: De bron linkt niet naar de brand.');
});

it('does not know a status that was never asked', function () {
    $this->get('/api/webmention/0123456789abcdef')->assertNotFound();
});

it('refuses what is not a fire on this site, without a job', function (array $data, string $reason) {
    Queue::fake();
    fakeWeb($this);

    $this->post('/api/webmention', $data)
        ->assertStatus(400)
        ->assertSee($reason);

    Queue::assertNothingPushed();
})->with([
    'no source' => [['target' => TARGET], 'geldige'],
    'not http' => [['source' => 'ftp://blog.example/x', 'target' => TARGET], 'geldige'],
    'the same' => [['source' => TARGET, 'target' => TARGET], 'niet hetzelfde'],
    'other site' => [['source' => SOURCE, 'target' => 'https://andere.example/brand/WF000042'], 'geen brand op deze site'],
    'unknown fire' => [['source' => SOURCE, 'target' => 'http://localhost:5180/brand/WF999999'], 'bestaat niet'],
    'quote in the URL' => [['source' => 'https://blog.example/"> <x', 'target' => TARGET], 'geldige'],
]);

it('lets one address send 10 Webmentions a minute, the 11th gets 429', function () {
    Queue::fake();
    fakeWeb($this);

    foreach (range(1, 10) as $number) {
        $this->post('/api/webmention', ['source' => SOURCE."-{$number}", 'target' => TARGET])->assertStatus(202);
    }

    $this->post('/api/webmention', ['source' => SOURCE.'-11', 'target' => TARGET])
        ->assertStatus(429)
        ->assertHeader('Retry-After');

    Queue::assertPushed(VerifyWebmention::class, 10);

    // Een ander IP-adres heeft zijn eigen teller.
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
        ->post('/api/webmention', ['source' => SOURCE.'-12', 'target' => TARGET])
        ->assertStatus(202);
});

it('counts refused Webmentions too', function () {
    fakeWeb($this);

    foreach (range(1, 10) as $number) {
        $this->post('/api/webmention', ['target' => TARGET])->assertStatus(400);
    }

    $this->post('/api/webmention', ['target' => TARGET])->assertStatus(429);
});
