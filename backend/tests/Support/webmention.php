<?php

// Gedeelde hulp voor de Webmention-tests: de DNS, de pod, Comunica en de bron nadoen.

use App\Jobs\VerifyWebmention;
use App\Services\HostResolver;
use App\Services\MentionStore;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const TARGET = 'http://localhost:5180/brand/WF000042';
const SOURCE = 'https://blog.example/heidebrand';

function webmentionSetup($test): void
{
    config([
        'wildfire.frontend_url' => 'http://localhost:5180',
        'wildfire.sparql_endpoint' => 'http://sparql.test/sparql',
        'wildfire.pod_url' => 'http://pod.test/wildfire/',
    ]);

    // De DNS nadoen. blog.example is publiek, intern.example wijst stiekem naar een intern adres.
    app()->instance(HostResolver::class, new class extends HostResolver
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

    // De vermelding zoals ze al in de pod staat (een rij van MentionStore::find), of null.
    $test->existing = null;
    // De links van de brand (schema:subjectOf), voor het versturen.
    $test->links = [];
    $test->source = '<html><head><title>Heidebrand in Hechtel-Eksel</title></head><body><a href="'.TARGET.'">de brand</a></body></html>';
}

function sparqlRows(array $rows)
{
    return Http::response(['results' => ['bindings' => array_map(
        fn (array $row) => array_map(fn (string $value) => ['value' => $value], $row),
        $rows,
    )]]);
}

// Wat Comunica en de pod antwoorden. Geeft null voor al de rest (de bron, een andere site).
function fakeData($test, Request $request)
{
    if (str_starts_with($request->url(), 'http://pod.test/')) {
        return Http::response('', 205);
    }

    if (! str_starts_with($request->url(), 'http://sparql.test/')) {
        return null;
    }

    $query = $request['query'];

    return match (true) {
        str_contains($query, 'SELECT ?titel ?datum') => sparqlRows($test->existing ? [$test->existing] : []),
        str_contains($query, 'schema:subjectOf') => sparqlRows(array_map(fn (string $link) => ['link' => $link], $test->links)),
        default => sparqlRows(str_contains($query, '"WF999999"') ? [] : [['x' => 'ja']]),
    };
}

// De pod, Comunica en de bron nadoen.
function fakeWeb($test, int $sourceStatus = 200): void
{
    Http::fake(fn (Request $request) => fakeData($test, $request)
        ?? Http::response($test->source, $sourceStatus, ['Content-Type' => 'text/html; charset=UTF-8']));
}

function patches(): array
{
    return Http::recorded(fn (Request $request) => $request->method() === 'PATCH')->map(fn ($pair) => $pair[0]->body())->values()->all();
}

// Laat de job meteen lopen en geeft terug wat hij in de cache zette: ['status' => ..., 'message' => ...].
function verify(string $source = SOURCE): array
{
    VerifyWebmention::dispatchSync($source, 'WF000042');

    return Cache::get(VerifyWebmention::cacheKey(app(MentionStore::class)->id($source, 'WF000042')));
}
