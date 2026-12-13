<?php

namespace App\Http\Controllers;

use App\Services\ActivityPub\Documents;
use App\Services\FeedWriter;
use App\Services\FireQueryBuilder;
use App\Services\SparqlClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

// De brand zelf, op één adres: /brand/WF000042. Wat je krijgt, hangt af van de Accept-header
// (content negotiation). Een mens met een browser krijgt de pagina, een programma krijgt de data.
//
//   curl -H "Accept: text/turtle" http://localhost:5180/brand/WF000042
//
// De frontend (vite.config.ts) stuurt een browser meteen naar de pagina. Al de rest komt hier.
class BrandController extends Controller
{
    // De formaten voor de data. Het eerste is wat je krijgt als je niets bijzonders vraagt (Accept: */*).
    private const FORMATS = [
        'text/turtle',
        'application/ld+json',
        'application/n-triples',
    ];

    private const ACTIVITY = 'application/activity+json';

    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
        private readonly Documents $documents,
        private readonly FeedWriter $feeds,
    ) {}

    public function __invoke(Request $request, string $code): Response|RedirectResponse|JsonResponse
    {
        $page = rtrim((string) config('wildfire.frontend_url'), '/')."/brand/{$code}";

        // Een browser vraagt uitdrukkelijk om HTML. Opent hij de backend rechtstreeks, dan gaat hij naar de pagina.
        // 303 See Other: "wat je zoekt, staat op een ander adres". Zo doen dereferenceerbare URI's het.
        if (str_contains((string) $request->header('Accept'), 'text/html')) {
            return redirect()->away($page, 303)->header('Vary', 'Accept');
        }

        // Mastodon en co. vragen ActivityStreams: dan krijg je de brand als bericht (Note).
        // Zo vind je een brand in Mastodon door de link van de brandpagina te plakken.
        if ($request->prefers([...self::FORMATS, self::ACTIVITY]) === self::ACTIVITY) {
            $row = $this->sparql->select($this->queries->feed([], 1, $code))[0] ?? null;

            return $row === null
                ? response('Deze brand bestaat niet.', 404, ['Content-Type' => 'text/plain; charset=UTF-8'])
                : response()->json(['@context' => Documents::CONTEXT, ...$this->documents->note($row)], 200, [
                    'Content-Type' => self::ACTIVITY,
                    'Vary' => 'Accept',
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        $format = $request->prefers(self::FORMATS) ?? 'text/turtle';

        $fire = $this->sparql->select($this->queries->fire($code))[0] ?? null;

        if ($fire === null) {
            return response('Deze brand bestaat niet.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $site = rtrim((string) config('wildfire.frontend_url'), '/');

        $response = response($this->sparql->construct($this->queries->brand($code), $format), 200, [
            'Content-Type' => "{$format}; charset=UTF-8",
            // Een cache moet weten dat hetzelfde adres iets anders geeft per Accept-header.
            'Vary' => 'Accept',
            // Waar je een Webmention naartoe stuurt, ook voor wie geen HTML leest.
            'Link' => "<{$site}/api/webmention>; rel=\"webmention\"",
        ]);

        // De RSS-feeds van de gemeente en de provincie van deze brand, elk in een eigen Link-header.
        // Zo vindt ook een programma dat geen HTML leest de feeds.
        foreach ($this->feeds->feedsFor(basename($fire['plaats'] ?? '')) as $feed) {
            $response->header('Link', "<{$site}/feeds/{$feed['path']}>; rel=\"alternate\"; type=\"application/rss+xml\"; title=\"{$feed['title']}\"", false);
        }

        return $response;
    }
}
