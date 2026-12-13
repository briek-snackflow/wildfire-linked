<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

// Verstuurt Webmentions: linkt een brand naar een pagina op een andere site (schema:subjectOf),
// dan laten we die site weten dat onze brandpagina naar haar linkt.
//
// Per link zijn dat twee stappen (https://www.w3.org/TR/webmention/#sending-webmentions):
// 1. Het endpoint zoeken: de pagina ophalen en kijken waar ze Webmentions wil ontvangen.
// 2. Daarheen een POST sturen met source=<onze brandpagina> en target=<de link>.
//
// Alles gaat via SafeFetcher. De link komt uit de data en het endpoint kiest de andere site, dus ook
// hier mag de server nooit naar een intern adres gestuurd worden (SSRF).
class WebmentionSender
{
    public function __construct(
        private readonly SafeFetcher $fetcher,
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
    ) {}

    /**
     * Stuurt voor één brand een Webmention naar elke link. Gooit nooit een fout door een andere site:
     * wat misliep, staat in het resultaat en in de log.
     *
     * Met $dryRun zoeken we enkel het endpoint en sturen we niets.
     *
     * @return list<array{target: string, endpoint: string|null, sent: bool, message: string}>
     */
    public function send(string $code, bool $dryRun = false): array
    {
        $source = rtrim((string) config('wildfire.frontend_url'), '/')."/brand/{$code}";
        $results = [];

        foreach (array_column($this->sparql->select($this->queries->links($code)), 'link') as $target) {
            $result = $this->sendOne($source, $target, $dryRun);
            $results[] = $result;

            $context = ['source' => $source, 'target' => $target, 'endpoint' => $result['endpoint']];
            $result['sent']
                ? Log::info("Webmention verstuurd: {$result['message']}", $context)
                : Log::warning("Webmention niet verstuurd: {$result['message']}", $context);
        }

        return $results;
    }

    /**
     * @return array{target: string, endpoint: string|null, sent: bool, message: string}
     */
    private function sendOne(string $source, string $target, bool $dryRun): array
    {
        $endpoint = null;

        try {
            $endpoint = $this->discover($target);

            if ($endpoint === null) {
                return ['target' => $target, 'endpoint' => null, 'sent' => false, 'message' => 'De pagina heeft geen Webmention-endpoint.'];
            }

            if ($dryRun) {
                // Wel al nakijken of we naar dit adres zouden mogen sturen.
                $this->fetcher->check($endpoint);

                return ['target' => $target, 'endpoint' => $endpoint, 'sent' => false, 'message' => 'Endpoint gevonden, niets verstuurd (--dry-run).'];
            }

            $response = $this->fetcher->post(
                $endpoint,
                http_build_query(['source' => $source, 'target' => $target]),
                ['Content-Type' => 'application/x-www-form-urlencoded', 'User-Agent' => 'Wildfire Cases Linked (Webmention)'],
            );

            // Elke 2xx is goed. Meestal is het 201 of 202: de andere site kijkt het later na.
            return $response->successful()
                ? ['target' => $target, 'endpoint' => $endpoint, 'sent' => true, 'message' => "Het endpoint antwoordde {$response->status()}."]
                : ['target' => $target, 'endpoint' => $endpoint, 'sent' => false, 'message' => "Het endpoint weigerde met status {$response->status()}."];
        } catch (Throwable $exception) {
            // Een RuntimeException van SafeFetcher heeft een reden in gewone taal. Al de rest is onverwacht.
            $reason = $exception instanceof RuntimeException ? $exception->getMessage() : 'Onverwachte fout: '.$exception->getMessage();

            return ['target' => $target, 'endpoint' => $endpoint, 'sent' => false, 'message' => $reason];
        }
    }

    /**
     * Zoekt het Webmention-endpoint van een pagina, zoals de standaard het voorschrijft
     * (https://www.w3.org/TR/webmention/#sender-discovers-receiver-webmention-endpoint):
     *
     * 1. Eerst de HTTP-header Link met rel="webmention".
     * 2. Anders de eerste <link> of <a> met rel="webmention" in de HTML, in de volgorde van de pagina.
     *
     * Een relatief adres hoort bij het adres van de pagina na de redirects. Een leeg adres (href="")
     * is de pagina zelf. rel mag meerdere woorden hebben, gescheiden door spaties.
     *
     * Geeft null als de pagina geen endpoint heeft. Gooit een RuntimeException als ze niet op te halen is.
     */
    public function discover(string $target): ?string
    {
        [$response, $final] = $this->fetcher->getWithUrl($target);

        // Er kunnen meerdere Link-headers zijn, en in één header meerdere links met komma's ertussen.
        foreach ($response->toPsrResponse()->getHeader('Link') as $header) {
            foreach ($this->headerLinks($header) as [$href, $rel]) {
                if ($this->isWebmention($rel) && ($endpoint = $this->resolve($href, $final)) !== null) {
                    return $endpoint;
                }
            }
        }

        if (! str_contains(strtolower((string) $response->header('Content-Type')), 'html')) {
            return null;
        }

        $document = new DOMDocument;
        // DOMDocument leest de HTML zoals een browser. Een endpoint in een commentaar (<!-- -->) of in
        // tekst (&lt;a ...&gt;) is dus geen element en vinden we niet. Zo hoort het.
        @$document->loadHTML('<?xml encoding="UTF-8">'.$response->body(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        // De | in XPath geeft de elementen in de volgorde van het document. Een element zonder href telt niet.
        foreach ((new DOMXPath($document))->query('//link[@href][@rel] | //a[@href][@rel]') ?: [] as $element) {
            if ($element instanceof DOMElement
                && $this->isWebmention($element->getAttribute('rel'))
                && ($endpoint = $this->resolve($element->getAttribute('href'), $final)) !== null) {
                return $endpoint;
            }
        }

        return null;
    }

    /**
     * Leest een Link-header, bv. <https://a.example/webmention>; rel="webmention", </other>; rel=other
     *
     * @return list<array{string, string}> per link het adres en de rel
     */
    private function headerLinks(string $header): array
    {
        $links = [];

        // Per link: <adres> en daarna de parameters (;naam=waarde of ;naam="waarde").
        preg_match_all('/<([^>]*)>((?:\s*;\s*[^\s=;,]+(?:\s*=\s*(?:"[^"]*"|[^\s";,]*))?)*)/', $header, $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            if (preg_match('/;\s*rel\s*=\s*(?:"([^"]*)"|([^\s";,]*))/i', $match[2], $rel) === 1) {
                $links[] = [$match[1], $rel[1] !== '' ? $rel[1] : ($rel[2] ?? '')];
            }
        }

        return $links;
    }

    // rel="webmention" of rel="iets webmention anders", maar niet rel="not-webmention".
    private function isWebmention(string $rel): bool
    {
        return in_array('webmention', preg_split('/\s+/', strtolower(trim($rel))) ?: [], true);
    }

    // Maakt van het gevonden adres een volledige URL, tegenover het adres van de pagina. De query
    // string (?a=b) blijft staan, want die hoort bij het endpoint.
    private function resolve(string $href, string $base): ?string
    {
        try {
            $url = UriResolver::resolve(new Uri($base), new Uri(trim($href)));
        } catch (Throwable) {
            return null;
        }

        return in_array($url->getScheme(), ['http', 'https'], true) ? (string) $url->withFragment('') : null;
    }
}
