<?php

namespace App\Listeners;

use App\Events\FireAdded;
use App\Services\FeedWriter;

// Schrijft de feeds opnieuw waar de nieuwe brand in hoort: alle, die van haar provincie en die van haar vegetatie.
// Laravel vindt deze listener zelf, omdat handle() een FireAdded verwacht.
class WriteFeeds
{
    public function __construct(private readonly FeedWriter $feeds) {}

    public function handle(FireAdded $event): void
    {
        $province = config("wildfire.municipalities.{$event->municipality}.province");

        $this->feeds->writeFor($province, $event->vegetation);
    }
}
