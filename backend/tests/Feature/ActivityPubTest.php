<?php

use App\Events\FireAdded;
use App\Services\HostResolver;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

// Een nagemaakte Mastodon-server: social.example, met de gebruiker vos en een eigen sleutelpaar.
const AP_ACTOR = 'https://social.example/users/vos';
const AP_INBOX = 'https://social.example/users/vos/inbox';
const AP_OURS = 'http://localhost:5180/ap/branden';

beforeEach(function () {
    config([
        'wildfire.frontend_url' => 'http://localhost:5180',
        'wildfire.sparql_endpoint' => 'http://sparql.test/sparql',
        'wildfire.pod_url' => 'http://pod.test/wildfire/',
        'wildfire.activitypub.key_path' => sys_get_temp_dir().'/wildfire-activitypub-test',
    ]);

    $this->app->instance(HostResolver::class, new class extends HostResolver
    {
        public function ips(string $host): array
        {
            return ['93.184.216.34'];
        }
    });

    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $private);
    $this->remotePrivate = $private;
    $this->remoteDocument = [
        'id' => AP_ACTOR,
        'type' => 'Person',
        'inbox' => AP_INBOX,
        'publicKey' => ['id' => AP_ACTOR.'#main-key', 'owner' => AP_ACTOR, 'publicKeyPem' => openssl_pkey_get_details($key)['key']],
    ];
    $this->followers = [];
});

// De pod, Comunica en social.example nadoen.
function fakeFediverse($test): void
{
    Http::fake(function (Request $request) use ($test) {
        if (str_starts_with($request->url(), 'http://pod.test/')) {
            return Http::response('', 205);
        }

        if (str_starts_with($request->url(), 'http://sparql.test/')) {
            $query = $request['query'];

            if (str_contains($query, 'as:Follow')) {
                $rows = array_map(fn ($actor, $inbox) => ['actor' => ['value' => $actor], 'inbox' => ['value' => $inbox]], array_keys($test->followers), $test->followers);

                return Http::response(['results' => ['bindings' => $rows]]);
            }

            return Http::response(['results' => ['bindings' => [array_map(fn ($v) => ['value' => $v], [
                'code' => 'WF000042', 'name' => 'Heidebrand Hechtel-Eksel', 'start' => '2021-04-04T18:35:00+02:00',
                'ha' => '7.67', 'gemeente' => 'Hechtel-Eksel', 'vegetatie' => 'Heide', 'oorzaak' => 'Sigaret',
            ])]]]);
        }

        if ($request->url() === AP_ACTOR) {
            return Http::response($test->remoteDocument);
        }

        return Http::response('', 202);
    });
}

// Een bericht van vos, getekend zoals Mastodon het doet.
function signedPost($test, array $activity, array $change = [])
{
    $body = $change['body'] ?? json_encode($activity);
    $date = $change['date'] ?? gmdate('D, d M Y H:i:s').' GMT';
    $digest = 'SHA-256='.base64_encode(hash('sha256', json_encode($activity), true));
    $text = "(request-target): post /ap/branden/inbox\nhost: localhost:5180\ndate: {$date}\ndigest: {$digest}";
    openssl_sign($text, $signature, $test->remotePrivate, OPENSSL_ALGO_SHA256);

    return $test->call('POST', 'http://localhost:5180/ap/branden/inbox', [], [], [], [
        'HTTP_HOST' => 'localhost:5180',
        'HTTP_DATE' => $date,
        'HTTP_DIGEST' => $digest,
        'HTTP_SIGNATURE' => 'keyId="'.AP_ACTOR.'#main-key",algorithm="rsa-sha256",headers="(request-target) host date digest",signature="'.base64_encode($signature).'"',
        'CONTENT_TYPE' => 'application/activity+json',
    ], $body);
}

function follow(string $actor = AP_ACTOR): array
{
    return ['@context' => 'https://www.w3.org/ns/activitystreams', 'id' => 'https://social.example/follows/1', 'type' => 'Follow', 'actor' => $actor, 'object' => AP_OURS];
}

it('finds the account with WebFinger', function () {
    $this->get('/.well-known/webfinger?resource=acct:branden@localhost:5180')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/jrd+json')
        ->assertJsonPath('links.0.href', AP_OURS);

    $this->get('/.well-known/webfinger?resource=acct:iemand@localhost:5180')->assertNotFound();
});

it('describes the account with its inbox and public key', function () {
    $this->get('/ap/branden')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/activity+json')
        ->assertJsonPath('inbox', AP_OURS.'/inbox')
        ->assertJsonPath('publicKey.id', AP_OURS.'#main-key')
        ->assertJsonPath('publicKey.publicKeyPem', fn (string $pem) => str_starts_with($pem, '-----BEGIN PUBLIC KEY-----'));
});

it('puts the newest fires in the outbox as notes', function () {
    fakeFediverse($this);

    $this->get('/ap/branden/outbox')
        ->assertOk()
        ->assertJsonPath('type', 'OrderedCollection')
        ->assertJsonPath('orderedItems.0.type', 'Create')
        ->assertJsonPath('orderedItems.0.object.id', 'http://localhost:5180/brand/WF000042')
        ->assertJsonPath('orderedItems.0.object.content', fn (string $html) => str_contains($html, '7,67 ha heide in Hechtel-Eksel'));
});

it('gives a fire as a note to whoever asks ActivityStreams', function () {
    fakeFediverse($this);

    $this->get('/brand/WF000042', ['Accept' => 'application/activity+json'])
        ->assertOk()
        ->assertHeader('Content-Type', 'application/activity+json')
        ->assertJsonPath('type', 'Note')
        ->assertJsonPath('attributedTo', AP_OURS);
});

it('accepts a signed follow, keeps it in the pod and answers with a signed Accept', function () {
    fakeFediverse($this);

    signedPost($this, follow())->assertStatus(202);

    $patch = Http::recorded(fn (Request $request) => $request->method() === 'PATCH')->first()[0];
    expect($patch->url())->toBe('http://pod.test/wildfire/followers.ttl')
        ->and($patch->body())->toContain('as:actor <'.AP_ACTOR.'>')
        ->and($patch->body())->toContain('<'.AP_ACTOR.'> ldp:inbox <'.AP_INBOX.'>');

    Http::assertSent(fn (Request $request) => $request->url() === AP_INBOX
        && $request['type'] === 'Accept'
        && $request['object']['id'] === 'https://social.example/follows/1'
        && str_contains($request->header('Signature')[0], 'keyId="'.AP_OURS.'#main-key"'));
});

it('refuses a follow without a signature', function () {
    fakeFediverse($this);

    $this->postJson('/ap/branden/inbox', follow())->assertStatus(401);
    Http::assertNotSent(fn (Request $request) => $request->method() === 'PATCH');
});

it('refuses a follow when the body was changed after signing', function () {
    fakeFediverse($this);

    signedPost($this, follow(), ['body' => json_encode(follow('https://social.example/users/wolf'))])
        ->assertStatus(401)
        ->assertJsonPath('message', 'De body past niet bij de Digest-header.');
});

it('refuses an old message that is sent again', function () {
    fakeFediverse($this);

    signedPost($this, follow(), ['date' => gmdate('D, d M Y H:i:s', time() - 7200).' GMT'])
        ->assertStatus(401)
        ->assertJsonPath('message', 'Het bericht is te oud of heeft geen geldige datum.');
});

it('refuses a follow in the name of someone else', function () {
    fakeFediverse($this);

    signedPost($this, follow('https://social.example/users/wolf'))
        ->assertStatus(401)
        ->assertJsonPath('message', 'De actor is niet wie tekende.');
});

it('does not let an address with > into the pod', function () {
    // De actor zelf klopt, maar zijn inbox probeert eigen triples in de pod te zetten.
    $this->remoteDocument['inbox'] = 'https://social.example/inbox> a <x';
    fakeFediverse($this);

    signedPost($this, follow())->assertStatus(400);
    Http::assertNotSent(fn (Request $request) => $request->method() === 'PATCH');
});

it('forgets a follower who unfollows', function () {
    $this->followers = [AP_ACTOR => AP_INBOX];
    fakeFediverse($this);

    signedPost($this, ['type' => 'Undo', 'actor' => AP_ACTOR, 'object' => follow()])->assertStatus(202);

    $patch = Http::recorded(fn (Request $request) => $request->method() === 'PATCH')->first()[0];
    expect($patch->body())->toContain('solid:deletes')->toContain('as:actor <'.AP_ACTOR.'>');
});

it('sends a new fire to every follower', function () {
    $this->followers = [AP_ACTOR => AP_INBOX];
    fakeFediverse($this);

    FireAdded::dispatch('WF000042', 'hechtel-eksel', 'heide');

    Http::assertSent(fn (Request $request) => $request->url() === AP_INBOX
        && $request['type'] === 'Create'
        && $request['object']['type'] === 'Note'
        && $request->hasHeader('Signature'));
});

it('signs what it sends so that the other server can check it with our public key', function () {
    fakeFediverse($this);

    signedPost($this, follow())->assertStatus(202);

    $accept = Http::recorded(fn (Request $request) => $request->url() === AP_INBOX)->first()[0];
    preg_match('/signature="([^"]+)"/', $accept->header('Signature')[0], $match);
    $text = "(request-target): post /users/vos/inbox\nhost: social.example\ndate: {$accept->header('Date')[0]}\ndigest: {$accept->header('Digest')[0]}";
    $publicKey = $this->get('/ap/branden')->json('publicKey.publicKeyPem');

    expect(openssl_verify($text, base64_decode($match[1]), $publicKey, OPENSSL_ALGO_SHA256))->toBe(1)
        ->and($accept->header('Digest')[0])->toBe('SHA-256='.base64_encode(hash('sha256', $accept->body(), true)));
});

it('refuses a key from a document that pretends to be someone else', function () {
    // social.example/users/vos geeft een document met het id van iemand op een andere server.
    $this->remoteDocument['id'] = 'https://mastodon.example/users/slachtoffer';
    $this->remoteDocument['publicKey']['owner'] = 'https://mastodon.example/users/slachtoffer';
    fakeFediverse($this);

    signedPost($this, follow('https://mastodon.example/users/slachtoffer'))
        ->assertStatus(401)
        ->assertJsonPath('message', 'De sleutel hoort niet bij deze actor.');
    Http::assertNotSent(fn (Request $request) => $request->method() === 'PATCH');
});

it('refuses a key whose owner is another actor', function () {
    $this->remoteDocument['publicKey']['owner'] = 'https://social.example/users/wolf';
    fakeFediverse($this);

    signedPost($this, follow())->assertStatus(401);
});
