<?php

namespace App\Http\Controllers;

use App\Services\FireQueryBuilder;
use App\Services\SparqlClient;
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

    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
    ) {}

    public function __invoke(Request $request, string $code): Response|RedirectResponse
    {
        $page = rtrim((string) config('wildfire.frontend_url'), '/')."/brand/{$code}";

        // Een browser vraagt uitdrukkelijk om HTML. Opent hij de backend rechtstreeks, dan gaat hij naar de pagina.
        // 303 See Other: "wat je zoekt, staat op een ander adres". Zo doen dereferenceerbare URI's het.
        if (str_contains((string) $request->header('Accept'), 'text/html')) {
            return redirect()->away($page, 303)->header('Vary', 'Accept');
        }

        $format = $request->prefers(self::FORMATS) ?? 'text/turtle';

        if ($this->sparql->select($this->queries->fire($code)) === []) {
            return response('Deze brand bestaat niet.', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return response($this->sparql->construct($this->queries->brand($code), $format), 200, [
            'Content-Type' => "{$format}; charset=UTF-8",
            // Een cache moet weten dat hetzelfde adres iets anders geeft per Accept-header.
            'Vary' => 'Accept',
            // Waar je een Webmention naartoe stuurt, ook voor wie geen HTML leest.
            'Link' => '<'.rtrim((string) config('wildfire.frontend_url'), '/').'/api/webmention>; rel="webmention"',
        ]);
    }
}
