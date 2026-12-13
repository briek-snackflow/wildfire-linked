<?php

namespace App\Http\Controllers;

use App\Http\Requests\FireCaseFilterRequest;
use App\Services\FeedWriter;
use DateTimeImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;

// Geeft de RSS-feeds door, met ETag en Last-Modified. Een feedlezer bewaart die twee en stuurt ze de
// volgende keer mee (If-None-Match en If-Modified-Since). Is er niets veranderd, dan krijgt hij enkel
// 304 Not Modified, zonder de feed zelf.
//
//   curl -i http://localhost:5180/feeds/alle.xml
//   curl -i -H 'If-None-Match: "..."' http://localhost:5180/feeds/alle.xml
class RssController extends Controller
{
    // De filters die in een eigen feed mogen. Al de rest wordt geweigerd.
    private const FILTERS = ['region', 'province', 'municipality', 'cause', 'vegetation', 'min_area', 'max_area'];

    // Hoelang een feedlezer of proxy de feed mag bewaren zonder opnieuw te vragen, in seconden.
    private const MAX_AGE = 300;

    public function __construct(private readonly FeedWriter $feeds) {}

    // Een vaste feed, bv. /feeds/provincie/limburg.xml. Het bestand is geschreven door FeedWriter.
    public function show(Request $request, string $path): Response
    {
        // Enkel de paden die we zelf kennen. Zo kan niemand met ../ een ander bestand opvragen.
        $known = in_array($path, array_column($this->feeds->feeds(), 'path'), true);
        $file = $this->feeds->directory().'/'.$path;

        if (! $known || ! File::isFile($file)) {
            return $this->text('Deze feed bestaat niet.', 404);
        }

        return $this->rss($request, File::get($file), File::lastModified($file));
    }

    // Een eigen feed, met de filters in de URL: /feeds/eigen.xml?province=limburg&min_area=1
    // Geen account nodig: het adres zelf is de instelling. De feed wordt gemaakt als iemand hem opvraagt
    // en blijft daarna enkele minuten bewaard, zodat een feedlezer niet telkens een SPARQL-query kost.
    public function custom(Request $request): Response
    {
        $query = array_filter($request->query(), fn (mixed $value) => $value !== null && $value !== '');
        $unknown = array_diff(array_keys($query), self::FILTERS);

        if ($unknown !== []) {
            return $this->text('Onbekende filter: '.implode(', ', $unknown).'. Wat wel kan: '.implode(', ', self::FILTERS).'.', 422);
        }

        $validator = Validator::make($query, $this->rules());

        if ($validator->fails()) {
            return $this->text('Deze filters hebben een waarde die niet kan: '.implode(', ', $validator->errors()->keys()).'.', 422);
        }

        $filters = $this->normalize($validator->validated());
        $self = '/feeds/eigen.xml'.($filters === [] ? '' : '?'.http_build_query($filters));
        $key = 'feeds:eigen:'.md5($self);
        // De generatie gaat omhoog bij elke nieuwe brand (zie WriteFeeds). Zo is de bewaarde feed dan oud.
        $generation = (int) Cache::get('feeds:eigen:generatie', 0);

        /** @var array{xml: string, built: int} $feed */
        $feed = Cache::remember("{$key}:{$generation}", (int) config('wildfire.custom_feed_ttl'), function () use ($filters, $self, $key) {
            // De query verwacht een lijst met gewesten, zoals op de kaart. Hier is het er hoogstens één.
            $rows = $this->feeds->rows([
                ...Arr::except($filters, 'region'),
                ...(isset($filters['region']) ? ['region' => [$filters['region']]] : []),
            ]);
            $hash = md5((string) json_encode($rows));

            // Staan er nog dezelfde branden in als de vorige keer, dan houdt de feed zijn datum en dus
            // ook zijn ETag. Zo krijgt een feedlezer 304, ook nadat de bewaarde feed verlopen is.
            /** @var array{hash: string, built: int}|null $previous */
            $previous = Cache::get("{$key}:versie");
            $built = $previous !== null && $previous['hash'] === $hash ? $previous['built'] : time();

            Cache::put("{$key}:versie", ['hash' => $hash, 'built' => $built], now()->addWeek());

            return [
                'xml' => $this->feeds->render($this->title($filters), $self, $rows, new DateTimeImmutable("@{$built}")),
                'built' => $built,
            ];
        });

        return $this->rss($request, $feed['xml'], $feed['built']);
    }

    /**
     * Dezelfde regels als voor de filters op de kaart, zodat er nooit eigen SPARQL in de query raakt.
     * Een gewest is hier één waarde, en de oppervlakte heeft een bovengrens.
     *
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            ...Arr::only((new FireCaseFilterRequest)->rules(), ['province', 'municipality', 'cause', 'vegetation']),
            'region' => 'in:'.implode(',', array_column(config('wildfire.regions'), 'code')),
            'min_area' => 'numeric|min:0|max:100000',
            'max_area' => 'numeric|min:0|max:100000',
        ];
    }

    /**
     * Altijd dezelfde volgorde en dezelfde schrijfwijze. ?min_area=1.0&province=limburg en
     * ?province=limburg&min_area=1 zijn zo dezelfde feed, met dezelfde bewaarde versie.
     *
     * @param  array<string, mixed>  $validated
     * @return array{region?: string, province?: string, municipality?: string, cause?: string, vegetation?: string, min_area?: float, max_area?: float}
     */
    private function normalize(array $validated): array
    {
        $filters = [];

        foreach (self::FILTERS as $name) {
            if (isset($validated[$name])) {
                $filters[$name] = str_ends_with($name, '_area')
                    ? round((float) $validated[$name], 2)
                    : (string) $validated[$name];
            }
        }

        /** @var array{region?: string, province?: string, municipality?: string, cause?: string, vegetation?: string, min_area?: float, max_area?: float} $filters */
        return $filters;
    }

    /**
     * De titel van een eigen feed, bv. "Eigen feed: Limburg, heide, vanaf 1 ha".
     *
     * @param  array{region?: string, province?: string, municipality?: string, cause?: string, vegetation?: string, min_area?: float, max_area?: float}  $filters
     */
    private function title(array $filters): string
    {
        $regions = array_column(config('wildfire.regions'), 'name', 'code');

        $parts = array_filter([
            $regions[$filters['region'] ?? ''] ?? null,
            config('wildfire.provinces.'.($filters['province'] ?? '').'.name'),
            config('wildfire.municipalities.'.($filters['municipality'] ?? '').'.name'),
            isset($filters['vegetation']) ? mb_strtolower((string) config("wildfire.vegetations.{$filters['vegetation']}.name")) : null,
            isset($filters['cause']) ? "oorzaak {$filters['cause']}" : null,
            isset($filters['min_area']) ? 'vanaf '.str_replace('.', ',', (string) $filters['min_area']).' ha' : null,
            isset($filters['max_area']) ? 'tot '.str_replace('.', ',', (string) $filters['max_area']).' ha' : null,
        ]);

        return $parts === [] ? 'Eigen feed: alle natuurbranden' : 'Eigen feed: '.implode(', ', $parts);
    }

    // De feed met alles wat een feedlezer nodig heeft om zuinig te zijn.
    private function rss(Request $request, string $xml, int $modified): Response
    {
        $response = response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);

        // De ETag is een hash van de inhoud: verandert er één teken, dan is de ETag anders.
        $response->setEtag(md5($xml));
        $response->setLastModified(new DateTimeImmutable("@{$modified}"));
        $response->setPublic();
        $response->setMaxAge(self::MAX_AGE);

        // Vergelijkt If-None-Match en If-Modified-Since met de twee hierboven. Klopt het, dan wordt dit
        // antwoord een 304 zonder inhoud.
        $response->isNotModified($request);

        return $response;
    }

    private function text(string $message, int $status): Response
    {
        return response($message, $status, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
