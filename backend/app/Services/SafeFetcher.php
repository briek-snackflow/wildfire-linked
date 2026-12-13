<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

// Haalt een webpagina van iemand anders op (Webmention, de sleutel van een ActivityPub-actor) of
// stuurt er iets naartoe (een ActivityPub-bericht naar een inbox).
//
// Gevaarlijk: wie een Webmention stuurt, kiest zelf de URL. Zonder controle kan hij de server laten
// praten met adressen die enkel van binnenuit bereikbaar zijn, zoals de pod, Comunica of 127.0.0.1.
// Dat heet SSRF (server-side request forgery). Daarom:
// - enkel http en https;
// - enkel publieke IP-adressen, geen 10.x, 192.168.x, 127.0.0.1, ::1 en zo;
// - curl gebruikt precies het adres dat we gecontroleerd hebben (CURLOPT_RESOLVE), zo kan de DNS
//   tussen controle en vraag niet nog snel naar een intern adres wijzen;
// - een redirect volgen we zelf, en elk nieuw adres wordt opnieuw gecontroleerd;
// - een korte timeout en een maximum grootte, die al tijdens het downloaden geldt.
class SafeFetcher
{
    private const MAX_REDIRECTS = 3;

    private const MAX_BYTES = 1_000_000;

    public function __construct(private readonly HostResolver $resolver) {}

    private const HTML = 'text/html, text/plain;q=0.8, */*;q=0.5';

    // Geeft de response terug, of gooit een RuntimeException met de reden in gewone taal.
    public function get(string $url, string $accept = self::HTML): Response
    {
        return $this->getWithUrl($url, $accept)[0];
    }

    /**
     * Zoals get(), maar geeft ook het laatste adres terug, na de redirects. Wie een Webmention
     * verstuurt, heeft dat nodig: een relatief endpoint hoort bij dat laatste adres.
     *
     * @return array{Response, string}
     */
    public function getWithUrl(string $url, string $accept = self::HTML): array
    {
        try {
            return $this->follow($url, $accept);
        } catch (ConnectionException $exception) {
            // Een time-out, een geweigerde verbinding, of de progress-functie die de download afbrak.
            // Guzzle verpakt die laatste fout twee keer, daarom zoeken we in de hele ketting.
            for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
                if ($cause instanceof RuntimeException && $cause->getMessage() === 'De bron is te groot.') {
                    throw $cause;
                }
            }

            throw new RuntimeException('De bron antwoordt niet.');
        }
    }

    /**
     * Stuurt een body met POST, met dezelfde controles op het adres. Een redirect volgen we hier niet:
     * een inbox die doorstuurt, krijgt het bericht niet.
     *
     * @param  array<string, string>  $headers
     */
    public function post(string $url, string $body, array $headers): Response
    {
        [$host, $port, $ip] = $this->check($url);

        try {
            return Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]],
            ])
                ->withHeaders(['User-Agent' => 'Wildfire Cases Linked (ActivityPub)', ...$headers])
                ->withBody($body, $headers['Content-Type'] ?? 'application/activity+json')
                ->connectTimeout(3)
                ->timeout(5)
                ->post($url);
        } catch (ConnectionException) {
            throw new RuntimeException('De inbox antwoordt niet.');
        }
    }

    /**
     * @return array{Response, string} de response en het adres waar ze vandaan komt
     */
    private function follow(string $url, string $accept): array
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            [$host, $port, $ip] = $this->check($url);

            $response = Http::withOptions([
                'allow_redirects' => false,
                'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]],
                // Stop meteen als de bron groter wordt dan MAX_BYTES, en niet pas als alles binnen is.
                // Zo kan een bron van een paar gigabyte het geheugen niet vullen.
                'progress' => function (int $total, int $downloaded): void {
                    if ($total > self::MAX_BYTES || $downloaded > self::MAX_BYTES) {
                        throw new RuntimeException('De bron is te groot.');
                    }
                },
            ])
                ->withHeaders(['User-Agent' => 'Wildfire Cases Linked'])
                ->accept($accept)
                ->connectTimeout(3)
                ->timeout(5)
                ->get($url);

            if ($response->redirect()) {
                $url = $this->absolute((string) $response->header('Location'), $url);

                continue;
            }

            if (strlen($response->body()) > self::MAX_BYTES) {
                throw new RuntimeException('De bron is te groot.');
            }

            return [$response, $url];
        }

        throw new RuntimeException('De bron stuurt te vaak door naar een ander adres.');
    }

    /**
     * @return array{string, int, string} host, poort en het gecontroleerde IP-adres
     */
    public function check(string $url): array
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('Enkel adressen met http of https zijn toegelaten.');
        }

        $ips = $this->resolver->ips(trim($host, '[]'));

        if ($ips === []) {
            throw new RuntimeException("De naam {$host} bestaat niet.");
        }

        foreach ($ips as $ip) {
            // FILTER_FLAG_GLOBAL_RANGE laat enkel publieke adressen door. PHPStan kent die vlag niet en denkt
            // dat dit nooit false is, maar 10.0.0.5 geeft wel false (zie WebmentionTest).
            // @phpstan-ignore identical.alwaysFalse
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
                throw new RuntimeException('Dit adres is niet publiek en wordt niet opgehaald.');
            }
        }

        return [$host, $parts['port'] ?? ($scheme === 'https' ? 443 : 80), $ips[0]];
    }

    // Een Location-header kan relatief zijn, bv. /nieuw. Dan hoort hij bij de host van de vorige URL.
    private function absolute(string $location, string $base): string
    {
        if (parse_url($location, PHP_URL_SCHEME)) {
            return $location;
        }

        $parts = parse_url($base);
        $origin = ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '').(isset($parts['port']) ? ":{$parts['port']}" : '');

        return $origin.'/'.ltrim($location, '/');
    }
}
