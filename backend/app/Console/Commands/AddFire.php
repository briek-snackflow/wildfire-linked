<?php

namespace App\Console\Commands;

use App\Events\FireAdded;
use App\Services\FireQueryBuilder;
use App\Services\FireTurtle;
use App\Services\PodClient;
use App\Services\SparqlClient;
use App\Services\WebUrl;
use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

// Voegt één brand toe aan de pod. Daarna volgt het event FireAdded, en dat schrijft de RSS-feeds opnieuw.
// Voorbeeld: php artisan wildfire:add genk --vegetation=heide --cause=kampvuur --area=2.5
class AddFire extends Command
{
    protected $signature = 'wildfire:add
        {municipality : De gemeente, bv. genk (zie config/wildfire.php)}
        {--vegetation= : heide, bos, duin of veen (standaard wat in de gemeente het eerst staat)}
        {--cause=onbekend : Een oorzaak uit causes.ttl, bv. sigaret of menselijk}
        {--area=1 : Oppervlakte in hectare}
        {--start= : Wanneer de brand begon, bv. "2026-07-14 15:30" (standaard nu)}
        {--end= : Wanneer de brand geblust was (standaard onbekend)}
        {--lon= : Lengtegraad (standaard het midden van de gemeente)}
        {--lat= : Breedtegraad (standaard het midden van de gemeente)}
        {--name= : Naam van de brand (standaard bv. Heidebrand Genk)}
        {--link=* : Een pagina op een andere site over deze brand, bv. een krantenartikel. Mag meerdere keren}';

    protected $description = 'Voeg een brand toe aan de Solid pod en schrijf de RSS-feeds opnieuw';

    public function handle(SparqlClient $sparql, FireQueryBuilder $queries, FireTurtle $turtle, PodClient $pod): int
    {
        $slug = $this->string($this->argument('municipality'));
        /** @var array{name: string, lon: float, lat: float, vegetations: list<string>}|null $municipality */
        $municipality = config("wildfire.municipalities.{$slug}");

        if ($municipality === null) {
            $this->error("De gemeente {$slug} bestaat niet. Kies uit: ".implode(', ', array_keys(config('wildfire.municipalities'))));

            return self::FAILURE;
        }

        // De oorzaken komen uit de pod zelf, zo kan je enkel een oorzaak kiezen die echt in causes.ttl staat.
        $causes = array_map(fn (array $row) => basename($row['oorzaak']), $sparql->select($queries->causes()));

        $options = [
            'vegetation' => $this->option('vegetation') ?? $municipality['vegetations'][0],
            'cause' => $this->option('cause'),
            'area' => $this->option('area'),
            'start' => $this->option('start'),
            'end' => $this->option('end'),
            'lon' => $this->option('lon') ?? $municipality['lon'],
            'lat' => $this->option('lat') ?? $municipality['lat'],
            'name' => $this->option('name'),
            'links' => $this->option('link'),
        ];

        $validator = Validator::make($options, [
            'vegetation' => ['required', Rule::in(array_keys(config('wildfire.vegetations')))],
            'cause' => ['required', Rule::in($causes)],
            'area' => 'required|numeric|min:0|max:100000',
            'start' => 'nullable|date',
            'end' => 'nullable|date|after_or_equal:start',
            // Ongeveer de grenzen van België.
            'lon' => 'required|numeric|between:2.5,6.5',
            'lat' => 'required|numeric|between:49.4,51.6',
            'name' => 'nullable|string|max:200',
            'links' => 'array|max:10',
            // De link komt tussen < > in de Turtle, dus enkel een nette http(s)-URL mag erdoor.
            'links.*' => [fn (string $attribute, mixed $value, Closure $fail) => is_string($value) && WebUrl::safe($value)
                ? null
                : $fail('Elke --link moet een geldige http- of https-URL zijn.')],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $zone = new DateTimeZone('Europe/Brussels');
        $start = $this->date($options['start'], $zone) ?? new DateTimeImmutable('now', $zone);
        $vegetation = $this->string($options['vegetation']);

        $last = $sparql->select($queries->lastCode())[0]['code'] ?? 'WF000000';
        $code = sprintf('WF%06d', (int) substr($last, 2) + 1);

        $fire = [
            'name' => $this->string($options['name']) ?: config("wildfire.vegetations.{$vegetation}.fire").' '.$municipality['name'],
            'municipality' => $slug,
            'vegetation' => $vegetation,
            'start' => $start,
            'end' => $this->date($options['end'], $zone),
            'lon' => (float) $options['lon'],
            'lat' => (float) $options['lat'],
            'area' => (float) $options['area'],
            'cause' => $this->string($options['cause']),
            'links' => array_values(array_unique(array_filter((array) $options['links'], is_string(...)))),
        ];

        // Elke toegevoegde brand krijgt een eigen activiteit (PROV): wie of wat haar maakte, en wanneer.
        $activity = "https://wildfire.example/run/add-{$code}";
        $triples = "<{$activity}> a prov:Activity ;\n"
            ."    rdfs:label \"Brand toegevoegd met php artisan wildfire:add\"@nl ;\n"
            .'    prov:startedAtTime '.$turtle->dateTime(new DateTimeImmutable('now', $zone))." .\n\n"
            .$turtle->fire($code, $fire, $activity);

        $pod->insert('fires.ttl', $triples, $turtle->prefixes());
        $this->info("{$code} ({$fire['name']}) staat in de pod.");

        FireAdded::dispatch($code, $slug, $vegetation);
        $this->info('De RSS-feeds zijn opnieuw geschreven.');

        if ($fire['links'] !== []) {
            // De listener SendWebmentions deed dat net. Wat er per link gebeurde, staat in de log.
            $this->info("Naar elke link is een Webmention geprobeerd (zie storage/logs/laravel.log, of php artisan wildfire:send-webmentions {$code}).");
        }

        return self::SUCCESS;
    }

    // Een optie of argument als tekst. Laravel geeft ze als mixed terug.
    private function string(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    private function date(mixed $value, DateTimeZone $zone): ?DateTimeImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return new DateTimeImmutable($value, $zone);
        } catch (Exception) {
            return null;
        }
    }
}
