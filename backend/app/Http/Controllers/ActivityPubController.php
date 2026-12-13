<?php

namespace App\Http\Controllers;

use App\Services\ActivityPub\Documents;
use App\Services\ActivityPub\FollowerStore;
use App\Services\ActivityPub\HttpSignature;
use App\Services\ActivityPub\Publisher;
use App\Services\FireQueryBuilder;
use App\Services\SparqlClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

/**
 * De branden als account in de fediverse. Wie in Mastodon @branden@localhost:5180 zoekt, komt hier:
 *
 * 1. WebFinger zet de naam om in het adres van de actor.
 * 2. De actor zegt waar de inbox, de outbox en de publieke sleutel staan.
 * 3. Wie volgt, stuurt een getekende Follow naar de inbox. Wij bewaren hem in de pod en sturen Accept.
 * 4. Bij een nieuwe brand krijgt elke volger een Create met een Note (zie AnnounceFire).
 */
class ActivityPubController extends Controller
{
    private const TYPE = 'application/activity+json';

    private const MAX_BODY = 100_000;

    public function __construct(
        private readonly Documents $documents,
        private readonly FollowerStore $followers,
        private readonly HttpSignature $signature,
        private readonly Publisher $publisher,
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
    ) {}

    // GET /.well-known/webfinger?resource=acct:branden@localhost:5180
    public function webfinger(Request $request): JsonResponse
    {
        $resource = (string) $request->query('resource');

        if (! in_array($resource, ['acct:'.$this->documents->handle(), $this->documents->actorId()], true)) {
            return response()->json(['message' => 'Dit account bestaat hier niet.'], 404);
        }

        return response()->json([
            'subject' => 'acct:'.$this->documents->handle(),
            'aliases' => [$this->documents->actorId()],
            'links' => [
                ['rel' => 'self', 'type' => self::TYPE, 'href' => $this->documents->actorId()],
                ['rel' => 'http://webfinger.net/rel/profile-page', 'type' => 'text/html', 'href' => rtrim((string) config('wildfire.frontend_url'), '/').'/'],
            ],
        ], 200, ['Content-Type' => 'application/jrd+json'], JSON_UNESCAPED_SLASHES);
    }

    public function actor(): JsonResponse
    {
        return $this->activity($this->documents->actor());
    }

    // De laatste 20 branden, de nieuwste eerst.
    public function outbox(): JsonResponse
    {
        $rows = $this->sparql->select($this->queries->feed([], (int) config('wildfire.feed_size', 20)));
        $items = array_map(fn (array $row) => $this->documents->create($this->documents->note($row)), $rows);

        return $this->activity([
            '@context' => Documents::CONTEXT,
            'id' => $this->documents->actorId().'/outbox',
            'type' => 'OrderedCollection',
            'totalItems' => count($items),
            'orderedItems' => array_map(function (array $item) {
                unset($item['@context']);

                return $item;
            }, $items),
        ]);
    }

    // Hoeveel volgers er zijn, maar niet wie. Wie ons volgt, hoeft de rest van de wereld niet te weten.
    public function followers(): JsonResponse
    {
        return $this->activity([
            '@context' => Documents::CONTEXT,
            'id' => $this->documents->actorId().'/followers',
            'type' => 'OrderedCollection',
            'totalItems' => count($this->followers->all()),
        ]);
    }

    public function inbox(Request $request): JsonResponse
    {
        if (strlen($request->getContent()) > self::MAX_BODY) {
            return response()->json(['message' => 'Het bericht is te groot.'], 413);
        }

        $activity = json_decode($request->getContent(), true);

        if (! is_array($activity) || ! is_string($activity['type'] ?? null)) {
            return response()->json(['message' => 'Dit is geen ActivityPub-bericht.'], 400);
        }

        try {
            $signer = $this->signature->verify($request);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 401);
        }

        // Je mag enkel in je eigen naam volgen of ontvolgen.
        if ($this->id($activity['actor'] ?? null) !== $signer['id']) {
            return response()->json(['message' => 'De actor is niet wie tekende.'], 401);
        }

        try {
            return match (true) {
                $activity['type'] === 'Follow' => $this->follow($activity, $signer['id'], $signer['document']),
                $activity['type'] === 'Undo' && ($activity['object']['type'] ?? null) === 'Follow' => $this->unfollow($signer['id']),
                // Al de rest (likes, antwoorden, ...) lezen we niet, maar we weigeren het ook niet.
                default => response()->json(['message' => 'Ontvangen.'], 202),
            };
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 400);
        }
    }

    /**
     * @param  array<string, mixed>  $follow
     * @param  array<string, mixed>  $document
     */
    private function follow(array $follow, string $actor, array $document): JsonResponse
    {
        if ($this->id($follow['object'] ?? null) !== $this->documents->actorId()) {
            return response()->json(['message' => 'Je kan hier enkel '.$this->documents->handle().' volgen.'], 400);
        }

        $inbox = $document['inbox'] ?? null;

        if (! is_string($inbox)) {
            return response()->json(['message' => 'De actor heeft geen inbox.'], 400);
        }

        $this->followers->add($actor, $inbox);
        $this->publisher->send($inbox, $this->documents->accept($follow));

        return response()->json(['message' => 'Je volgt nu '.$this->documents->handle().'.'], 202);
    }

    private function unfollow(string $actor): JsonResponse
    {
        $this->followers->remove($actor);

        return response()->json(['message' => 'Je volgt '.$this->documents->handle().' niet meer.'], 202);
    }

    // actor of object is een adres ("https://...") of een object met een id.
    private function id(mixed $value): ?string
    {
        $id = is_array($value) ? ($value['id'] ?? null) : $value;

        return is_string($id) ? $id : null;
    }

    /**
     * @param  array<string, mixed>  $document
     */
    private function activity(array $document): JsonResponse
    {
        return response()->json($document, 200, ['Content-Type' => self::TYPE], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
