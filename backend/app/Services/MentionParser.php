<?php

namespace App\Services;

use DateTimeImmutable;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Exception;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Throwable;

// Leest de pagina die een Webmention stuurde: staat de link naar de brand er echt in, en wat
// vertelt de pagina over zichzelf?
//
// Dat laatste halen we uit microformats (https://microformats.org/wiki/h-entry). Dat zijn gewone
// class-namen in de HTML die zeggen wat iets is:
//
//   <article class="h-entry">
//     <h1 class="p-name">Heidebrand gezien</h1>
//     <a class="p-author h-card" href="https://jan.example"><img class="u-photo" src="/jan.jpg" alt=""> Jan</a>
//     <time class="dt-published" datetime="2026-12-10T10:00:00+01:00">10 december</time>
//     <p class="p-summary">Ik zag rook boven de heide.</p>
//   </article>
//
// p- is tekst, u- is een URL, dt- is een datum, e- is een stuk HTML. h-entry is een bericht,
// h-card is een persoon. Een bekende parser (mf2/mf2) geeft op PHP 8.4 waarschuwingen die in elk
// antwoord van de API terechtkomen, daarom lezen we zelf de paar eigenschappen die we nodig hebben.
//
// Alles wat hier buiten gaat, is gewone tekst zonder HTML, of een gecontroleerde http(s)-URL.
class MentionParser
{
    private const TITLE_LENGTH = 200;

    private const SUMMARY_LENGTH = 280;

    private const NAME_LENGTH = 100;

    // Sommige servers sturen HTML als text/plain. Begint de tekst met <html of <!doctype html,
    // dan lezen we ze toch als HTML.
    public function isHtml(string $body, string $contentType): bool
    {
        return str_contains(strtolower($contentType), 'html')
            || preg_match('/^\s*(<!doctype html|<html)/i', $body) === 1;
    }

    // Staat er een link naar target in de bron? In HTML moet het een echte link zijn (href of src),
    // in gewone tekst volstaat de URL zelf.
    public function linksTo(string $body, string $target, bool $isHtml): bool
    {
        if (! $isHtml) {
            return str_contains($body, $target);
        }

        return $this->linkIn($this->xpath($body), null, $target);
    }

    /**
     * Wat de bron over zichzelf zegt. Zonder h-entry blijft enkel de titel over (de <title> of de
     * eerste <h1>), en zonder titel de naam van de site.
     *
     * @return array{title: string, summary: string|null, published: string|null, permalink: string|null, author: array{name: string, url: string|null, photo: string|null}|null}
     */
    public function parse(string $body, string $source, string $target, bool $isHtml): array
    {
        $host = (string) parse_url($source, PHP_URL_HOST);
        $mention = ['title' => '', 'summary' => null, 'published' => null, 'permalink' => null, 'author' => null];

        if (! $isHtml) {
            return [...$mention, 'title' => $host];
        }

        $xpath = $this->xpath($body);
        $entry = $this->entry($xpath, $target);

        if ($entry !== null) {
            $name = $this->property($xpath, $entry, 'p-name');
            $summary = $this->property($xpath, $entry, 'p-summary') ?? $this->property($xpath, $entry, 'e-content');
            $published = $this->property($xpath, $entry, 'dt-published');
            $url = $this->property($xpath, $entry, 'u-url');

            $mention['title'] = $name ? $this->clean($this->text($name), self::TITLE_LENGTH) : '';
            $mention['summary'] = $summary ? ($this->clean($summary->textContent, self::SUMMARY_LENGTH) ?: null) : null;
            $mention['published'] = $published ? $this->date($this->attribute($published, ['datetime', 'title', 'value'])) : null;
            $mention['permalink'] = $url ? $this->permalink($this->url($this->attribute($url, ['href', 'src']), $source), $source) : null;
        }

        if ($mention['title'] === '') {
            $mention['title'] = $this->pageTitle($xpath) ?? $host;
        }

        $mention['author'] = $this->author($xpath, $entry, $source);

        return $mention;
    }

    // Het bericht dat over de brand gaat. Staan er meerdere h-entry's op de pagina (bv. een overzicht
    // van een blog), dan nemen we het eerste waar de link naar de brand in staat.
    private function entry(DOMXPath $xpath, string $target): ?DOMElement
    {
        $entries = $this->elements($xpath, '//*['.$this->hasClass('h-entry').']');

        foreach ($entries as $entry) {
            if ($this->linkIn($xpath, $entry, $target)) {
                return $entry;
            }
        }

        return $entries[0] ?? null;
    }

    /**
     * De auteur. Eerst de p-author van het bericht, dan een h-card die los op de pagina staat, dan een
     * link met rel="author".
     *
     * @return array{name: string, url: string|null, photo: string|null}|null
     */
    private function author(DOMXPath $xpath, ?DOMElement $entry, string $source): ?array
    {
        $element = $entry ? ($this->property($xpath, $entry, 'p-author') ?? $this->property($xpath, $entry, 'u-author')) : null;

        // Een h-card die in geen enkel ander microformat zit, hoort bij de hele pagina.
        $element ??= $this->elements($xpath, '//*['.$this->hasClass('h-card').' and not(ancestor::*['.$this->isMicroformat().'])]')[0] ?? null;

        if ($element !== null && $this->hasClassToken($element, 'h-card')) {
            $name = $this->property($xpath, $element, 'p-name') ?? $element;
            $link = $this->property($xpath, $element, 'u-url') ?? $element;
            $photo = $this->property($xpath, $element, 'u-photo')
                ?? ($element->nodeName === 'img' ? $element : null)
                ?? $this->elements($xpath, './/img[@src]', $element)[0] ?? null;

            // Staat er geen tekst in de h-card, enkel een foto, dan is de alt-tekst van de foto de naam.
            $text = trim($this->text($name)) !== '' ? $this->text($name) : ($photo?->getAttribute('alt') ?? '');

            return $this->person(
                $text,
                $this->url($this->attribute($link, ['href'], false), $source),
                $photo ? $this->url($this->attribute($photo, ['src', 'href', 'data'], false), $source) : null,
            );
        }

        // Een p-author zonder h-card: gewoon een naam, of een link naar de auteur.
        $element ??= $this->elements($xpath, '//a['.$this->relIs('author').'][@href] | //link['.$this->relIs('author').'][@href]')[0] ?? null;

        if ($element === null) {
            return null;
        }

        return $this->person($this->text($element), $this->url($this->attribute($element, ['href'], false), $source), null);
    }

    /**
     * @return array{name: string, url: string|null, photo: string|null}|null
     */
    private function person(string $name, ?string $url, ?string $photo): ?array
    {
        $name = $this->clean($name, self::NAME_LENGTH);

        // Geen naam maar wel een adres: dan is de naam van de site de naam.
        if ($name === '' && $url !== null) {
            $name = (string) parse_url($url, PHP_URL_HOST);
        }

        return $name === '' ? null : ['name' => $name, 'url' => $url, 'photo' => $photo];
    }

    // Het element met deze eigenschap (bv. p-name) dat bij $root zelf hoort. Een p-name binnen de
    // h-card van de auteur is de naam van de auteur, niet de titel van het bericht. Daarom slaan we
    // alles over wat in een ander microformat binnen $root zit.
    private function property(DOMXPath $xpath, DOMElement $root, string $class): ?DOMElement
    {
        foreach ($this->elements($xpath, './/*['.$this->hasClass($class).']', $root) as $element) {
            for ($parent = $element->parentNode; $parent instanceof DOMElement && $parent !== $root; $parent = $parent->parentNode) {
                if (preg_match('/(^|\s)h-[a-z]/', $parent->getAttribute('class')) === 1) {
                    continue 2;
                }
            }

            return $element;
        }

        return null;
    }

    private function linkIn(DOMXPath $xpath, ?DOMElement $root, string $target): bool
    {
        foreach ($this->elements($xpath, ($root ? './/' : '//').'*[@href or @src]', $root) as $element) {
            if (trim($element->getAttribute('href')) === $target || trim($element->getAttribute('src')) === $target) {
                return true;
            }
        }

        return false;
    }

    // De tekst van een element. Bij een afbeelding is dat de alt-tekst, bij <abbr title=""> de title.
    private function text(DOMElement $element): string
    {
        return match (true) {
            $element->nodeName === 'img' => $element->getAttribute('alt'),
            $element->nodeName === 'abbr' && $element->hasAttribute('title') => $element->getAttribute('title'),
            default => $element->textContent,
        };
    }

    /**
     * De eerste van deze attributen die er is. Is er geen, dan de tekst van het element (zo mag een
     * u-url ook gewoon als tekst op de pagina staan), tenzij $orText false is.
     *
     * @param  list<string>  $names
     */
    private function attribute(DOMElement $element, array $names, bool $orText = true): string
    {
        foreach ($names as $name) {
            if ($element->hasAttribute($name)) {
                return trim($element->getAttribute($name));
            }
        }

        return $orText ? trim($element->textContent) : '';
    }

    // Maakt van een (misschien relatieve) URL een volledige. Enkel http en https komen erdoor, dus
    // geen javascript: of data:.
    private function url(string $value, string $base): ?string
    {
        if ($value === '') {
            return null;
        }

        try {
            $url = (string) UriResolver::resolve(new Uri($base), new Uri($value));
        } catch (Throwable) {
            return null;
        }

        return WebUrl::safe($url) ? $url : null;
    }

    // De u-url van het bericht tonen we enkel als ze op dezelfde site staat als de bron. Anders kan
    // een pagina doen alsof ze een bericht van iemand anders is.
    private function permalink(?string $url, string $source): ?string
    {
        if ($url === null || $url === $source) {
            return null;
        }

        return parse_url($url, PHP_URL_HOST) === parse_url($source, PHP_URL_HOST) ? $url : null;
    }

    // Een datum zoals 2026-12-10 of 2026-12-10T10:00:00+01:00, klaar voor xsd:dateTime.
    private function date(string $value): ?string
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}([T ][0-9:.]+)?(Z|[+-]\d{2}:?\d{2})?$/', $value) !== 1) {
            return null;
        }

        try {
            return (new DateTimeImmutable($value))->format('Y-m-d\TH:i:sP');
        } catch (Exception) {
            return null;
        }
    }

    // De titel van de pagina: de <title>, anders de eerste <h1>.
    private function pageTitle(DOMXPath $xpath): ?string
    {
        foreach (['//title', '//h1'] as $path) {
            $text = $this->clean((string) $xpath->evaluate("string({$path})"), self::TITLE_LENGTH);
            if ($text !== '') {
                return $text;
            }
        }

        return null;
    }

    // Gewone tekst op één lijn: geen tags, geen vreemde tekens, niet te lang.
    // textContent is al tekst, maar een pagina kan &lt;script&gt; schrijven en dan staat er toch
    // <script> in. strip_tags haalt ook dat weg.
    private function clean(string $text, int $length): string
    {
        $text = strip_tags($text);
        $text = (string) preg_replace('/[\p{Cc}\p{Cf}\s]+/u', ' ', $text);
        $text = trim($text);

        return mb_strlen($text) > $length ? rtrim(mb_substr($text, 0, $length - 1)).'…' : $text;
    }

    /**
     * @return list<DOMElement>
     */
    private function elements(DOMXPath $xpath, string $path, ?DOMElement $root = null): array
    {
        $found = [];

        foreach ($xpath->query($path, $root) ?: [] as $node) {
            if ($node instanceof DOMElement) {
                $found[] = $node;
            }
        }

        return $found;
    }

    // XPath kent geen "heeft deze class". Dit is de gewone omweg: zet spaties rond de lijst en zoek
    // het woord met spaties errond, zo past h-entry niet op h-entry-foto.
    private function hasClass(string $class): string
    {
        return "contains(concat(' ', normalize-space(@class), ' '), ' {$class} ')";
    }

    // Is dit element een microformat (h-entry, h-card, h-feed, ...)?
    private function isMicroformat(): string
    {
        return "starts-with(normalize-space(@class), 'h-') or contains(normalize-space(@class), ' h-')";
    }

    private function hasClassToken(DOMElement $element, string $class): bool
    {
        return in_array($class, preg_split('/\s+/', trim($element->getAttribute('class'))) ?: [], true);
    }

    // Een XPath-test voor rel="author". rel mag meerdere woorden hebben, en hoofdletters tellen niet.
    private function relIs(string $rel): string
    {
        return "contains(concat(' ', normalize-space(translate(@rel, 'ABCDEFGHIJKLMNOPQRSTUVWXYZ', 'abcdefghijklmnopqrstuvwxyz')), ' '), ' {$rel} ')";
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        // HTML van iemand anders is zelden perfect. De fouten negeren we.
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        $xpath = new DOMXPath($document);

        // Scripts en stijlen zijn geen tekst van de pagina. Weg ermee, anders staan ze in de samenvatting.
        foreach ($this->elements($xpath, '//script | //style | //template') as $element) {
            $element->parentNode?->removeChild($element);
        }

        return $xpath;
    }
}
