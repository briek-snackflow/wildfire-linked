<?php

namespace App\Console\Commands;

use App\Services\FireTurtle;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Console\Command;

// Maakt de fictieve data als Turtle: places.ttl (gewesten, provincies, gemeenten) en fires.ttl (de branden).
// Met dezelfde seed krijg je altijd exact dezelfde bestanden, zo kan je ze vergelijken in git.
class GenerateFires extends Command
{
    protected $signature = 'wildfire:generate
        {--count=200 : Hoeveel branden}
        {--seed=42 : Startwaarde voor het toeval}
        {--path= : Map voor de bestanden (standaard config wildfire.data_path)}';

    protected $description = 'Maak fictieve branden als Turtle (places.ttl en fires.ttl)';

    public function __construct(private readonly FireTurtle $turtle)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = (int) $this->option('count');
        $seed = (int) $this->option('seed');
        $path = rtrim((string) ($this->option('path') ?: config('wildfire.data_path')), '/');

        if (! is_dir($path)) {
            mkdir($path, 0755, true);
        }

        // Vanaf hier geeft mt_rand() altijd dezelfde reeks getallen.
        mt_srand($seed);

        $fires = [];
        for ($i = 0; $i < $count; $i++) {
            $fires[] = $this->makeFire();
        }

        // Oudste brand eerst, dan krijgen de codes dezelfde volgorde als de datums.
        usort($fires, fn (array $a, array $b) => $a['start'] <=> $b['start']);

        file_put_contents("{$path}/places.ttl", $this->placesTurtle());
        file_put_contents("{$path}/fires.ttl", $this->firesTurtle($fires, $seed));

        $this->info("{$count} branden geschreven naar {$path}/fires.ttl, plaatsen naar {$path}/places.ttl");

        return self::SUCCESS;
    }

    /**
     * Eén fictieve brand, nog als gewone PHP-array.
     *
     * @return array{name: string, municipality: string, vegetation: string, start: DateTimeImmutable, end: DateTimeImmutable|null, lon: float, lat: float, area: float, cause: string}
     */
    private function makeFire(): array
    {
        /** @var array<string, array{name: string, lon: float, lat: float, weight: int, vegetations: list<string>}> $municipalities */
        $municipalities = config('wildfire.municipalities');

        $slug = $this->pick(array_map(fn (array $m) => $m['weight'], $municipalities));
        $municipality = $municipalities[$slug];
        $vegetation = $municipality['vegetations'][mt_rand(0, count($municipality['vegetations']) - 1)];

        // Meeste branden in de lente en de zomer, als het droog is.
        $month = (int) $this->pick([1 => 1, 2 => 2, 3 => 6, 4 => 10, 5 => 8, 6 => 7, 7 => 8, 8 => 7, 9 => 3, 10 => 2, 11 => 1, 12 => 1]);
        $start = (new DateTimeImmutable('now', new DateTimeZone('Europe/Brussels')))
            ->setDate(mt_rand(2020, 2025), $month, mt_rand(1, 28))
            ->setTime(mt_rand(10, 19), mt_rand(0, 11) * 5);

        // Bij 7 op 10 branden is het einde gekend. Zo heb je in SPARQL een reden voor OPTIONAL.
        $end = mt_rand(1, 10) <= 7 ? $start->modify('+'.mt_rand(1, 10).' hours') : null;

        // Veel kleine branden en een paar grote: -log(toeval) geeft zo'n verdeling.
        $area = min(300, 0.05 + -log(1 - $this->random()) * 4);

        return [
            // Bv. Heidebrand Genk.
            'name' => config("wildfire.vegetations.{$vegetation}.fire").' '.$municipality['name'],
            'municipality' => $slug,
            'vegetation' => $vegetation,
            'start' => $start,
            'end' => $end,
            // Een punt tot ongeveer 3 km van het midden van de gemeente.
            'lon' => $municipality['lon'] + ($this->random() - 0.5) * 0.06,
            'lat' => $municipality['lat'] + ($this->random() - 0.5) * 0.04,
            'area' => $area,
            'cause' => $this->pick(config('wildfire.causes')),
        ];
    }

    private function placesTurtle(): string
    {
        $lines = [$this->header('Gewesten, provincies en gemeenten. Gemaakt door php artisan wildfire:generate.')];

        foreach (config('wildfire.regions') as $slug => $region) {
            $lines[] = "gewest:{$slug} a schema:AdministrativeArea ;";
            $lines[] = "    schema:name {$this->turtle->text($region['name'])} ;";
            $lines[] = "    owl:sameAs wd:{$region['wikidata']} ;";
            $lines[] = "    dct:identifier \"{$region['code']}\" .";
            $lines[] = '';
        }

        foreach (config('wildfire.provinces') as $slug => $province) {
            $lines[] = "provincie:{$slug} a schema:AdministrativeArea ;";
            $lines[] = "    schema:name {$this->turtle->text($province['name'])} ;";
            $lines[] = "    owl:sameAs wd:{$province['wikidata']} ;";
            $lines[] = "    schema:containedInPlace gewest:{$province['region']} .";
            $lines[] = '';
        }

        foreach (config('wildfire.municipalities') as $slug => $municipality) {
            // Een gemeente ligt in een provincie, of rechtstreeks in een gewest (Brussel).
            $parent = isset($municipality['province'])
                ? "provincie:{$municipality['province']}"
                : "gewest:{$municipality['region']}";

            $lines[] = "gem:{$slug} a schema:AdministrativeArea ;";
            $lines[] = "    schema:name {$this->turtle->text($municipality['name'])} ;";
            // Dezelfde gemeente in Wikidata. Zo is onze gem:genk gekoppeld aan alles wat Wikidata over Genk weet.
            $lines[] = "    owl:sameAs wd:{$municipality['wikidata']} ;";
            $lines[] = "    schema:containedInPlace {$parent} .";
            $lines[] = '';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<array{name: string, municipality: string, vegetation: string, start: DateTimeImmutable, end: DateTimeImmutable|null, lon: float, lat: float, area: float, cause: string}>  $fires
     */
    private function firesTurtle(array $fires, int $seed): string
    {
        $activity = "https://wildfire.example/run/seed-{$seed}";
        $lines = [$this->header('Fictieve natuurbranden. Gemaakt door php artisan wildfire:generate.')];

        // Wie of wat deze data maakte (PROV). Elke brand verwijst hiernaar.
        $lines[] = "<{$activity}> a prov:Activity ;";
        $lines[] = '    rdfs:label "Generator van fictieve branden"@nl ;';
        $lines[] = "    dct:description \"php artisan wildfire:generate --seed={$seed}\" .";
        $lines[] = '';

        foreach ($fires as $index => $fire) {
            $lines[] = $this->turtle->fire(sprintf('WF%06d', $index + 1), $fire, $activity);
        }

        return implode("\n", $lines);
    }

    private function header(string $comment): string
    {
        return "# {$comment}\n# Alle data is fictief.\n\n".$this->turtle->prefixes();
    }

    /**
     * Kiest een sleutel uit [sleutel => gewicht]. Een groter gewicht wordt vaker gekozen.
     *
     * @param  array<int|string, int>  $weights
     */
    private function pick(array $weights): string
    {
        $roll = mt_rand(1, (int) array_sum($weights));

        foreach ($weights as $key => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return (string) $key;
            }
        }

        return (string) array_key_last($weights);
    }

    // Een toevalsgetal tussen 0 en 1.
    private function random(): float
    {
        return mt_rand() / mt_getrandmax();
    }
}
