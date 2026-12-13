<?php

namespace App\Listeners;

use App\Events\FireAdded;
use App\Services\WebmentionSender;
use Illuminate\Support\Facades\Log;
use Throwable;

// Heeft de nieuwe brand links naar andere sites (wildfire:add --link=...), dan krijgt elk van die
// sites een Webmention. Net als WriteFeeds en AnnounceFire luistert deze listener naar FireAdded.
//
// Een site die niet antwoordt of geen Webmentions kent, mag het toevoegen van een brand nooit laten
// mislukken. Daarom vangt deze listener elke fout op en schrijft hij ze in de log.
class SendWebmentions
{
    public function __construct(private readonly WebmentionSender $sender) {}

    public function handle(FireAdded $event): void
    {
        try {
            $this->sender->send($event->code);
        } catch (Throwable $exception) {
            Log::warning("De Webmentions voor {$event->code} konden niet verstuurd worden: {$exception->getMessage()}");
        }
    }
}
