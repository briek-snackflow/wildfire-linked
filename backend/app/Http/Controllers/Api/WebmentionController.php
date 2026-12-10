<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\FireQueryBuilder;
use App\Services\MentionStore;
use App\Services\SafeFetcher;
use App\Services\SparqlClient;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

// Ontvangt een Webmention (https://www.w3.org/TR/webmention/).
//
// Iemand schrijft een blog over een brand en linkt naar http://localhost:5180/brand/WF000042.
// Zijn site stuurt dan: POST /api/webmention met source=<zijn pagina> en target=<de brand>.
// Wij geloven dat niet zomaar: we halen de bron op en kijken of de link er echt in staat.
// Klopt het, dan komt de vermelding in de pod en verschijnt ze op de brandpagina.
//
// Alles gebeurt meteen, zonder wachtrij. Het antwoord is dus 200 (gelukt) of 400 (met de reden).
class WebmentionController extends Controller
{
    public function __construct(
        private readonly SafeFetcher $fetcher,
        private readonly MentionStore $mentions,
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
    ) {}

    public function __invoke(Request $request): Response
    {
        $source = $request->string('source')->trim()->toString();
        $target = $request->string('target')->trim()->toString();

        if (! $this->isUrl($source) || ! $this->isUrl($target)) {
            return $this->fail('source en target moeten allebei een geldige http- of https-URL zijn.');
        }

        if ($source === $target) {
            return $this->fail('source en target mogen niet hetzelfde zijn.');
        }

        // Het doel moet een van onze branden zijn, bv. http://localhost:5180/brand/WF000042.
        $site = preg_quote(rtrim((string) config('wildfire.frontend_url'), '/'), '#');
        if (! preg_match("#^{$site}/brand/(WF[0-9]{6})$#", $target, $match)) {
            return $this->fail('target is geen brand op deze site.');
        }

        $code = $match[1];
        if ($this->sparql->select($this->queries->fire($code)) === []) {
            return $this->fail("De brand {$code} bestaat niet.");
        }

        try {
            $response = $this->fetcher->get($source);
        } catch (RuntimeException $exception) {
            return $this->fail('De bron kon niet opgehaald worden. '.$exception->getMessage());
        }

        // 410 Gone: de pagina is weg. Dan verdwijnt ook de vermelding (zo zegt de standaard het).
        if ($response->status() === 410) {
            $this->mentions->delete($source, $code);

            return $this->ok('De bron is verwijderd, de vermelding ook.');
        }

        if (! $response->successful()) {
            return $this->fail("De bron gaf status {$response->status()}.");
        }

        $html = $response->body();
        // Sommige servers sturen HTML als text/plain. Begint de tekst met <html of <!doctype html,
        // dan lezen we ze toch als HTML.
        $isHtml = str_contains((string) $response->header('Content-Type'), 'html')
            || preg_match('/^\s*(<!doctype html|<html)/i', $html) === 1;

        if (! $this->linksTo($html, $target, $isHtml)) {
            // Stond de link er vroeger wel in, dan halen we de oude vermelding weg.
            $deleted = $this->mentions->delete($source, $code);

            return $deleted
                ? $this->ok('De bron linkt niet meer naar de brand. De vermelding is verwijderd.')
                : $this->fail('De bron linkt niet naar de brand.');
        }

        $this->mentions->save($source, $code, $this->title($html, $isHtml) ?? (string) parse_url($source, PHP_URL_HOST));

        return $this->ok('Bedankt, de vermelding staat op de brandpagina.');
    }

    // Een absolute http- of https-URL, zonder tekens die in Turtle tussen < > een probleem geven.
    private function isUrl(string $url): bool
    {
        return strlen($url) <= 2000
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && preg_match('#^https?://[A-Za-z0-9\-._~:/?\#\[\]@!$&\'()*+,;=%]+$#', $url) === 1;
    }

    // Staat er een link naar target in de bron? In HTML moet het een echte link zijn (href of src),
    // in gewone tekst volstaat de URL zelf.
    private function linksTo(string $body, string $target, bool $isHtml): bool
    {
        if (! $isHtml) {
            return str_contains($body, $target);
        }

        $xpath = $this->xpath($body);

        foreach ($xpath->query('//*[@href or @src]') ?: [] as $element) {
            /** @var \DOMElement $element */
            if (trim($element->getAttribute('href')) === $target || trim($element->getAttribute('src')) === $target) {
                return true;
            }
        }

        return false;
    }

    // De titel van de bron: de <title>, anders de eerste <h1>.
    private function title(string $body, bool $isHtml): ?string
    {
        if (! $isHtml) {
            return null;
        }

        $xpath = $this->xpath($body);

        foreach (['//title', '//h1'] as $path) {
            $text = trim((string) preg_replace('/\s+/', ' ', $xpath->evaluate("string({$path})")));
            if ($text !== '') {
                return mb_substr($text, 0, 200);
            }
        }

        return null;
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        // HTML van iemand anders is zelden perfect. De fouten negeren we, we zoeken enkel links.
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        return new DOMXPath($document);
    }

    private function ok(string $message): Response
    {
        return response($message, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function fail(string $message): Response
    {
        return response($message, 400, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
