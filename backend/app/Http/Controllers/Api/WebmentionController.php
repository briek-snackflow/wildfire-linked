<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\VerifyWebmention;
use App\Services\FireQueryBuilder;
use App\Services\MentionStore;
use App\Services\SparqlClient;
use App\Services\WebUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

// Ontvangt een Webmention (https://www.w3.org/TR/webmention/).
//
// Iemand schrijft een blog over een brand en linkt naar http://localhost:5180/brand/WF000042.
// Zijn site stuurt dan: POST /api/webmention met source=<zijn pagina> en target=<de brand>.
// Wij geloven dat niet zomaar: we halen de bron op en kijken of de link er echt in staat.
// Klopt het, dan komt de vermelding in de pod en verschijnt ze op de brandpagina.
//
// Hier gebeurt enkel wat snel kan: zijn source en target in orde, en bestaat de brand? Zo niet,
// dan is het antwoord 400 met de reden. Is het in orde, dan gaat de echte controle naar de
// wachtrij (de job VerifyWebmention) en is het antwoord 202 Accepted: "ontvangen, we kijken het na".
// In de Location-header staat een adres waar je kan volgen wat ervan geworden is.
class WebmentionController extends Controller
{
    public function __construct(
        private readonly MentionStore $mentions,
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
    ) {}

    public function store(Request $request): Response
    {
        $source = $request->string('source')->trim()->toString();
        $target = $request->string('target')->trim()->toString();

        if (! WebUrl::safe($source) || ! WebUrl::safe($target)) {
            return $this->text('source en target moeten allebei een geldige http- of https-URL zijn.', 400);
        }

        if ($source === $target) {
            return $this->text('source en target mogen niet hetzelfde zijn.', 400);
        }

        // Het doel moet een van onze branden zijn, bv. http://localhost:5180/brand/WF000042.
        $site = rtrim((string) config('wildfire.frontend_url'), '/');
        if (! preg_match('#^'.preg_quote($site, '#').'/brand/(WF[0-9]{6})$#', $target, $match)) {
            return $this->text('target is geen brand op deze site.', 400);
        }

        $code = $match[1];
        if ($this->sparql->select($this->queries->fire($code)) === []) {
            return $this->text("De brand {$code} bestaat niet.", 400);
        }

        $id = $this->mentions->id($source, $code);
        $status = "{$site}/api/webmention/{$id}";

        // Eerst "bezig" in de cache, dan de job. Loopt de job meteen (sync), dan staat het echte
        // resultaat er al als het antwoord vertrekt.
        Cache::put(VerifyWebmention::cacheKey($id), ['status' => 'pending', 'message' => 'De Webmention wacht op controle.'], now()->addDay());
        VerifyWebmention::dispatch($source, $code);

        return $this->text("De Webmention is ontvangen en wordt gecontroleerd. Het resultaat staat op {$status}", 202)
            ->header('Location', $status);
    }

    // Wat er van een Webmention geworden is: pending, accepted, removed of rejected, met de reden.
    public function status(string $id): Response
    {
        /** @var array{status: string, message: string}|null $result */
        $result = Cache::get(VerifyWebmention::cacheKey($id));

        return $result === null
            ? $this->text('Deze Webmention kennen we niet (meer).', 404)
            : $this->text("{$result['status']}: {$result['message']}", 200);
    }

    private function text(string $message, int $status): Response
    {
        return response($message."\n", $status, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
