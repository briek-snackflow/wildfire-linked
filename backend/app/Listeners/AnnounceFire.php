<?php

namespace App\Listeners;

use App\Events\FireAdded;
use App\Services\ActivityPub\Documents;
use App\Services\ActivityPub\FollowerStore;
use App\Services\ActivityPub\Publisher;
use App\Services\FireQueryBuilder;
use App\Services\SparqlClient;

// Een nieuwe brand komt als bericht in de inbox van elke volger in de fediverse (Mastodon en co.).
// Net als WriteFeeds luistert deze listener naar FireAdded. wildfire:add weet er niets van.
class AnnounceFire
{
    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
        private readonly FollowerStore $followers,
        private readonly Documents $documents,
        private readonly Publisher $publisher,
    ) {}

    public function handle(FireAdded $event): void
    {
        $inboxes = array_unique($this->followers->all());
        $row = $this->sparql->select($this->queries->feed([], 1, $event->code))[0] ?? null;

        if ($inboxes === [] || $row === null) {
            return;
        }

        $activity = $this->documents->create($this->documents->note($row));

        foreach ($inboxes as $inbox) {
            $this->publisher->send($inbox, $activity);
        }
    }
}
