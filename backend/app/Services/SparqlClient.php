<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

// Stuurt een SPARQL-query naar Comunica en geeft de rijen terug.
// Comunica leest daarvoor de Turtle-bestanden uit de Solid pod (zie docker-compose.yml).
class SparqlClient
{
    /**
     * Een SELECT-query. Elke rij is [variabele => waarde], bv. ['code' => 'WF000042'].
     * Een variabele zonder waarde (bv. uit OPTIONAL) staat niet in de rij.
     *
     * @return list<array<string, string>>
     */
    public function select(string $query, int $timeout = 15): array
    {
        $response = Http::asForm()
            ->accept('application/sparql-results+json')
            ->timeout($timeout)
            ->post(config('wildfire.sparql_endpoint'), ['query' => $query])
            ->throw();

        /** @var list<array<string, array{value: string}>> $bindings */
        $bindings = $response->json('results.bindings', []);

        return array_map(
            fn (array $binding) => array_map(fn (array $term) => $term['value'], $binding),
            $bindings,
        );
    }

    /**
     * Een CONSTRUCT-query. Die geeft triples terug, in het formaat dat je vraagt:
     * text/turtle, application/ld+json of application/n-triples. Comunica zet ze om.
     */
    public function construct(string $query, string $format): string
    {
        return Http::asForm()
            ->accept($format)
            ->timeout(15)
            ->post(config('wildfire.sparql_endpoint'), ['query' => $query])
            ->throw()
            ->body();
    }
}
