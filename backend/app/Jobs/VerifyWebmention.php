<?php

namespace App\Jobs;

use App\Services\MentionParser;
use App\Services\MentionStore;
use App\Services\SafeFetcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

// Controleert één Webmention, in de wachtrij. WebmentionController heeft al nagekeken dat source een
// URL is en dat de brand bestaat. Hier gebeurt het trage werk: de bron ophalen en kijken of de link
// naar de brand er echt in staat. Klopt het, dan komt de vermelding in de pod.
//
// Zo krijgt de afzender meteen antwoord (202 Accepted) en kan een trage bron de site niet ophouden.
// Dat raadt de standaard ook aan: https://www.w3.org/TR/webmention/#receiving-webmentions
//
// Met QUEUE_CONNECTION=sync (de standaard in .env) loopt de job meteen, nog voor het antwoord
// vertrekt. Handig voor de demo: er is geen worker nodig. Met QUEUE_CONNECTION=database en
// php artisan queue:work loopt hij echt op de achtergrond, zonder dat de code verandert.
//
// Het resultaat komt een dag in de cache, zodat GET /api/webmention/{id} kan zeggen wat er gebeurde.
class VerifyWebmention implements ShouldQueue
{
    use Queueable;

    // Enkel als de pod of Comunica even niet antwoordt, proberen we opnieuw. Een bron die niet klopt,
    // is gewoon geweigerd en geeft geen fout.
    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly string $source,
        public readonly string $code,
    ) {}

    public static function cacheKey(string $id): string
    {
        return "webmention.{$id}";
    }

    public function handle(SafeFetcher $fetcher, MentionStore $mentions, MentionParser $parser): void
    {
        $target = rtrim((string) config('wildfire.frontend_url'), '/')."/brand/{$this->code}";

        try {
            $response = $fetcher->get($this->source);
        } catch (RuntimeException $exception) {
            // Een intern adres, een time-out, te groot, te veel redirects: SafeFetcher zegt waarom.
            $this->finish($mentions, 'rejected', 'De bron kon niet opgehaald worden. '.$exception->getMessage());

            return;
        }

        // 410 Gone: de pagina is weg. Dan verdwijnt ook de vermelding (zo zegt de standaard het).
        if ($response->status() === 410) {
            $mentions->delete($this->source, $this->code);
            $this->finish($mentions, 'removed', 'De bron is verwijderd, de vermelding ook.');

            return;
        }

        if (! $response->successful()) {
            $this->finish($mentions, 'rejected', "De bron gaf status {$response->status()}.");

            return;
        }

        $body = $response->body();
        $isHtml = $parser->isHtml($body, (string) $response->header('Content-Type'));

        if (! $parser->linksTo($body, $target, $isHtml)) {
            // Stond de link er vroeger wel in, dan halen we de oude vermelding weg.
            if ($mentions->delete($this->source, $this->code)) {
                $this->finish($mentions, 'removed', 'De bron linkt niet meer naar de brand. De vermelding is verwijderd.');
            } else {
                $this->finish($mentions, 'rejected', 'De bron linkt niet naar de brand.');
            }

            return;
        }

        $mentions->save($this->source, $this->code, $parser->parse($body, $this->source, $target, $isHtml));
        $this->finish($mentions, 'accepted', 'De vermelding staat op de brandpagina.');
    }

    private function finish(MentionStore $mentions, string $status, string $message): void
    {
        Cache::put(self::cacheKey($mentions->id($this->source, $this->code)), ['status' => $status, 'message' => $message], now()->addDay());

        Log::info("Webmention {$status}: {$message}", ['source' => $this->source, 'brand' => $this->code]);
    }
}
