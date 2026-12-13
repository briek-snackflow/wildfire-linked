<?php

namespace App\Services\ActivityPub;

use App\Services\SafeFetcher;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * HTTP Signatures, zoals Mastodon ze gebruikt. Wie een ActivityPub-bericht stuurt, tekent een paar
 * headers met zijn private sleutel. De ontvanger haalt de publieke sleutel bij de actor op en
 * controleert. Zo kan niemand een Follow sturen uit naam van iemand anders.
 *
 * De getekende tekst is één regel per header, bv.:
 *
 *   (request-target): post /ap/branden/inbox
 *   host: localhost:5180
 *   date: Thu, 10 Dec 2026 10:00:00 GMT
 *   digest: SHA-256=...
 */
class HttpSignature
{
    // Een bericht ouder dan dit weigeren we. Zo kan niemand een oud, getekend bericht opnieuw sturen.
    private const MAX_AGE = 3600;

    public function __construct(
        private readonly KeyPair $keys,
        private readonly SafeFetcher $fetcher,
    ) {}

    /**
     * De headers voor een getekende POST van ons naar een inbox.
     *
     * @return array<string, string>
     */
    public function sign(string $url, string $body, string $keyId): array
    {
        $parts = parse_url($url);
        $host = ($parts['host'] ?? '').(isset($parts['port']) ? ":{$parts['port']}" : '');
        $path = ($parts['path'] ?? '/').(isset($parts['query']) ? "?{$parts['query']}" : '');

        $headers = [
            'Host' => $host,
            'Date' => gmdate('D, d M Y H:i:s').' GMT',
            'Digest' => 'SHA-256='.base64_encode(hash('sha256', $body, true)),
            'Content-Type' => 'application/activity+json',
        ];

        $text = implode("\n", [
            "(request-target): post {$path}",
            "host: {$headers['Host']}",
            "date: {$headers['Date']}",
            "digest: {$headers['Digest']}",
        ]);

        openssl_sign($text, $signature, $this->keys->privateKey(), OPENSSL_ALGO_SHA256);

        $headers['Signature'] = sprintf(
            'keyId="%s",algorithm="rsa-sha256",headers="(request-target) host date digest",signature="%s"',
            $keyId,
            base64_encode($signature),
        );

        return $headers;
    }

    /**
     * Controleert de handtekening van een binnenkomend bericht. Geeft de actor terug die tekende,
     * met zijn document (daar staat zijn inbox in). Gooit een RuntimeException als iets niet klopt.
     *
     * @return array{id: string, document: array<string, mixed>}
     */
    public function verify(Request $request): array
    {
        $fields = $this->parse((string) $request->header('Signature'));
        $names = explode(' ', strtolower($fields['headers'] ?? 'date'));

        foreach (['(request-target)', 'host', 'date', 'digest'] as $required) {
            if (! in_array($required, $names, true)) {
                throw new RuntimeException("De handtekening dekt {$required} niet.");
            }
        }

        $date = strtotime((string) $request->header('Date'));

        if ($date === false || abs(time() - $date) > self::MAX_AGE) {
            throw new RuntimeException('Het bericht is te oud of heeft geen geldige datum.');
        }

        $digest = 'SHA-256='.base64_encode(hash('sha256', $request->getContent(), true));

        if (! hash_equals($digest, (string) $request->header('Digest'))) {
            throw new RuntimeException('De body past niet bij de Digest-header.');
        }

        $text = implode("\n", array_map(fn (string $name) => $name === '(request-target)'
            ? '(request-target): '.strtolower($request->method()).' '.$request->getRequestUri()
            : "{$name}: ".$request->header($name), $names));

        $actor = $this->actor($fields['keyId'] ?? '');
        $key = $actor['document']['publicKey']['publicKeyPem'] ?? '';

        if (openssl_verify($text, base64_decode($fields['signature'] ?? ''), $key, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('De handtekening klopt niet.');
        }

        return $actor;
    }

    /**
     * Haalt de actor op bij wie de sleutel hoort. keyId is bv. https://mastodon.social/users/x#main-key.
     *
     * @return array{id: string, document: array<string, mixed>}
     */
    private function actor(string $keyId): array
    {
        $url = strtok($keyId, '#');

        if (! is_string($url)) {
            throw new RuntimeException('De handtekening heeft geen keyId.');
        }

        $document = $this->fetcher->get($url, 'application/activity+json, application/ld+json')->json();

        // De sleutel moet bij de actor horen die we ophaalden. Anders kan iemand op zijn eigen server een
        // document zetten met het id van iemand anders en zijn eigen sleutel, en zo in diens naam volgen.
        // Daarom: het id is precies het adres dat we ophaalden, de sleutel is die uit de handtekening,
        // en de eigenaar van de sleutel is diezelfde actor.
        if (! is_array($document)
            || ($document['id'] ?? null) !== $url
            || ($document['publicKey']['id'] ?? null) !== $keyId
            || ($document['publicKey']['owner'] ?? null) !== $url) {
            throw new RuntimeException('De sleutel hoort niet bij deze actor.');
        }

        return ['id' => $url, 'document' => $document];
    }

    /**
     * keyId="...",algorithm="...",headers="...",signature="..." naar een array.
     *
     * @return array<string, string>
     */
    private function parse(string $header): array
    {
        preg_match_all('/(\w+)="([^"]*)"/', $header, $matches, PREG_SET_ORDER);

        return array_column($matches, 2, 1);
    }
}
