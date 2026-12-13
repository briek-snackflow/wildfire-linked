<?php

namespace App\Services\ActivityPub;

use DateTimeImmutable;

/**
 * De JSON-documenten van ActivityPub. ActivityPub is JSON-LD met de woordenschat ActivityStreams:
 * een Person (wie), een Note (een bericht), en activiteiten als Create, Follow en Accept.
 *
 * Alle adressen beginnen met de frontend (http://localhost:5180), want dat is het adres dat de
 * buitenwereld ziet. Vite stuurt /ap/ en /.well-known/ door naar de backend.
 */
class Documents
{
    public const CONTEXT = 'https://www.w3.org/ns/activitystreams';

    public const PUBLIC = 'https://www.w3.org/ns/activitystreams#Public';

    public function __construct(private readonly KeyPair $keys) {}

    public function actorId(): string
    {
        return $this->base().'/ap/'.config('wildfire.activitypub.username');
    }

    // De naam zoals mensen hem intikken in Mastodon: branden@localhost:5180.
    public function handle(): string
    {
        $parts = parse_url($this->base());

        return config('wildfire.activitypub.username').'@'.($parts['host'] ?? '').(isset($parts['port']) ? ":{$parts['port']}" : '');
    }

    /**
     * Het account. Een andere server leest hier de inbox (waar je berichten naartoe stuurt) en de
     * publieke sleutel (om onze handtekening te controleren).
     *
     * @return array<string, mixed>
     */
    public function actor(): array
    {
        $id = $this->actorId();

        return [
            '@context' => [self::CONTEXT, 'https://w3id.org/security/v1'],
            'id' => $id,
            'type' => 'Service',
            'preferredUsername' => config('wildfire.activitypub.username'),
            'name' => config('wildfire.activitypub.name'),
            'summary' => '<p>'.e((string) config('wildfire.activitypub.summary')).'</p>',
            'url' => $this->base().'/',
            'inbox' => "{$id}/inbox",
            'outbox' => "{$id}/outbox",
            'followers' => "{$id}/followers",
            'manuallyApprovesFollowers' => false,
            'publicKey' => [
                'id' => "{$id}#main-key",
                'owner' => $id,
                'publicKeyPem' => $this->keys->publicKey(),
            ],
        ];
    }

    /**
     * Eén brand als bericht. Het id is het adres van de brandpagina: wie daar
     * application/activity+json vraagt, krijgt deze Note (zie BrandController).
     *
     * @param  array<string, string>  $row  een rij uit FireQueryBuilder::feed()
     * @return array<string, mixed>
     */
    public function note(array $row): array
    {
        $url = $this->base()."/brand/{$row['code']}";
        $area = number_format((float) $row['ha'], 2, ',', '.');

        return [
            'id' => $url,
            'type' => 'Note',
            'attributedTo' => $this->actorId(),
            'url' => $url,
            'published' => (new DateTimeImmutable($row['start']))->format(DATE_ATOM),
            'to' => [self::PUBLIC],
            'cc' => [$this->actorId().'/followers'],
            'content' => sprintf(
                '<p>Nieuwe brand: <a href="%s">%s</a>. %s ha %s in %s. Oorzaak: %s.</p>',
                e($url),
                e($row['name']),
                e($area),
                e(mb_strtolower($row['vegetatie'])),
                e($row['gemeente']),
                e(mb_strtolower($row['oorzaak'])),
            ),
        ];
    }

    /**
     * "Wij maken dit bericht". Zo komt een Note in de outbox en in de inbox van een volger.
     *
     * @param  array<string, mixed>  $note
     * @return array<string, mixed>
     */
    public function create(array $note): array
    {
        return [
            '@context' => self::CONTEXT,
            'id' => $note['id'].'#create',
            'type' => 'Create',
            'actor' => $this->actorId(),
            'published' => $note['published'],
            'to' => $note['to'],
            'cc' => $note['cc'],
            'object' => $note,
        ];
    }

    /**
     * "Ja, je volgt ons nu", als antwoord op een Follow. object is de Follow zoals hij binnenkwam.
     *
     * @param  array<string, mixed>  $follow
     * @return array<string, mixed>
     */
    public function accept(array $follow): array
    {
        return [
            '@context' => self::CONTEXT,
            'id' => $this->actorId().'#accept-'.substr(hash('sha256', json_encode($follow) ?: ''), 0, 16),
            'type' => 'Accept',
            'actor' => $this->actorId(),
            'object' => $follow,
        ];
    }

    private function base(): string
    {
        return rtrim((string) config('wildfire.frontend_url'), '/');
    }
}
