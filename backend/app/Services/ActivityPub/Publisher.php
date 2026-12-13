<?php

namespace App\Services\ActivityPub;

use App\Services\SafeFetcher;
use Illuminate\Support\Facades\Log;
use RuntimeException;

// Stuurt een activiteit (Create, Accept) getekend naar een inbox. Lukt het bij één volger niet,
// dan schrijven we dat in de log en gaan we verder met de volgende.
class Publisher
{
    public function __construct(
        private readonly HttpSignature $signature,
        private readonly SafeFetcher $fetcher,
        private readonly Documents $documents,
    ) {}

    /**
     * @param  array<string, mixed>  $activity
     */
    public function send(string $inbox, array $activity): bool
    {
        $body = (string) json_encode($activity, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $headers = $this->signature->sign($inbox, $body, $this->documents->actorId().'#main-key');

        try {
            $response = $this->fetcher->post($inbox, $body, $headers);
        } catch (RuntimeException $exception) {
            Log::warning("ActivityPub: {$inbox} kreeg niets. {$exception->getMessage()}");

            return false;
        }

        if (! $response->successful()) {
            Log::warning("ActivityPub: {$inbox} antwoordde {$response->status()}.");
        }

        return $response->successful();
    }
}
