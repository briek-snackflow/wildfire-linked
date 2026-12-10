<?php

namespace App\Console\Commands;

use App\Services\FeedWriter;
use Illuminate\Console\Command;

// Schrijft alle RSS-feeds opnieuw. Nodig na scripts/load.sh, want dan staan er andere branden in de pod.
// Bij een nieuwe brand gebeurt het vanzelf (zie FireAdded en WriteFeeds).
class WriteAllFeeds extends Command
{
    protected $signature = 'wildfire:feeds';

    protected $description = 'Schrijf alle RSS-feeds in public/feeds opnieuw';

    public function handle(FeedWriter $feeds): int
    {
        $written = $feeds->writeAll();

        $this->info(count($written).' feeds geschreven naar '.$feeds->directory());

        return self::SUCCESS;
    }
}
