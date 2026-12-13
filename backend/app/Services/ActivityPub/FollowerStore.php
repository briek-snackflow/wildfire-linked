<?php

namespace App\Services\ActivityPub;

use App\Services\PodClient;
use App\Services\SparqlClient;
use InvalidArgumentException;

/**
 * De volgers, als triples in followers.ttl in de pod. Eén volger ziet er zo uit:
 *
 *   volger:3f2a... a as:Follow ;
 *       as:actor <https://mastodon.social/users/iemand> ;
 *       as:object <http://localhost:5180/ap/branden> .
 *   <https://mastodon.social/users/iemand> ldp:inbox <https://mastodon.social/users/iemand/inbox> .
 *
 * as: is ActivityStreams, dezelfde woordenschat als de JSON van ActivityPub. ldp:inbox is wat
 * ActivityPub in JSON "inbox" noemt.
 */
class FollowerStore
{
    private const FILE = 'followers.ttl';

    private const PREFIXES = <<<'TURTLE'
        @prefix as:     <https://www.w3.org/ns/activitystreams#> .
        @prefix ldp:    <http://www.w3.org/ns/ldp#> .
        @prefix volger: <https://wildfire.example/volger/> .

        TURTLE;

    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly PodClient $pod,
        private readonly Documents $documents,
    ) {}

    public function add(string $actor, string $inbox): void
    {
        $this->iri($actor);
        $this->iri($inbox);

        if ($this->inbox($actor) !== null) {
            return;
        }

        $this->pod->insert(self::FILE, <<<TURTLE
            {$this->uri($actor)} a as:Follow ;
                as:actor <{$actor}> ;
                as:object <{$this->documents->actorId()}> .
            <{$actor}> ldp:inbox <{$inbox}> .

            TURTLE, self::PREFIXES);
    }

    public function remove(string $actor): bool
    {
        $this->iri($actor);
        $inbox = $this->inbox($actor);

        if ($inbox === null) {
            return false;
        }

        $this->pod->patch(
            self::FILE,
            where: '',
            deletes: <<<TURTLE
                {$this->uri($actor)} a as:Follow ;
                    as:actor <{$actor}> ;
                    as:object <{$this->documents->actorId()}> .
                <{$actor}> ldp:inbox <{$inbox}> .
                TURTLE,
            inserts: '',
            prefixes: self::PREFIXES,
        );

        return true;
    }

    /**
     * Alle volgers met hun inbox.
     *
     * @return array<string, string> actor => inbox
     */
    public function all(): array
    {
        $rows = $this->sparql->select(<<<SPARQL
            PREFIX as:  <https://www.w3.org/ns/activitystreams#>
            PREFIX ldp: <http://www.w3.org/ns/ldp#>
            SELECT ?actor ?inbox WHERE {
              ?follow a as:Follow ;
                      as:actor ?actor ;
                      as:object <{$this->documents->actorId()}> .
              ?actor ldp:inbox ?inbox .
            }
            ORDER BY ?actor
            SPARQL);

        $followers = [];

        foreach ($rows as $row) {
            if (isset($row['actor'], $row['inbox'])) {
                $followers[$row['actor']] = $row['inbox'];
            }
        }

        return $followers;
    }

    private function inbox(string $actor): ?string
    {
        return $this->all()[$actor] ?? null;
    }

    /**
     * Een adres van buitenaf komt tussen <...> in Turtle en SPARQL. Met een > of een spatie erin kan
     * iemand er eigen triples mee in de pod zetten (zoals SQL-injectie). Daarom enkel een gewoon
     * http- of https-adres zonder tekens die in een IRI niet mogen.
     */
    private function iri(string $url): void
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (! in_array($scheme, ['http', 'https'], true)
            || filter_var($url, FILTER_VALIDATE_URL) === false
            || preg_match('/[\s<>"{}|\\^`]/', $url) === 1) {
            throw new InvalidArgumentException('Dit is geen geldig adres voor een volger.');
        }
    }

    // De URI van een volger komt uit zijn adres. Volgt dezelfde persoon opnieuw, dan is het dezelfde URI.
    private function uri(string $actor): string
    {
        return 'volger:'.substr(hash('sha256', $actor), 0, 16);
    }
}
