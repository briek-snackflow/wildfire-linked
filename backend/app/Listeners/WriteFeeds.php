<?php

namespace App\Listeners;

use App\Events\FireAdded;
use App\Services\FeedWriter;
use Illuminate\Support\Facades\Cache;

// Schrijft de feeds opnieuw waar de nieuwe brand in hoort: alle, die van haar gemeente, die van haar provincie
// (of Brussel) en die van haar vegetatie.
// Laravel vindt deze listener zelf, omdat handle() een FireAdded verwacht.
class WriteFeeds
{
    public function __construct(private readonly FeedWriter $feeds) {}

    public function handle(FireAdded $event): void
    {
        $this->feeds->writeFor($event->municipality, $event->vegetation);

        // Eigen feeds (eigen.xml) worden bewaard. Een nieuwe generatie maakt ze allemaal ongeldig, zodat
        // de nieuwe brand er meteen in staat en niet pas na 5 minuten.
        Cache::forever('feeds:eigen:generatie', (int) Cache::get('feeds:eigen:generatie', 0) + 1);
    }
}
