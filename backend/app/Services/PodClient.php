<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

// Schrijft naar de Solid pod. Lezen gaat altijd via SPARQL (SparqlClient), schrijven gaat hier.
class PodClient
{
    /**
     * Voegt triples toe aan een bestand in de pod, met een N3 Patch (Solid Protocol).
     * De pod past de patch toe op het bestand zelf. Je hoeft het bestand dus niet eerst op te halen en
     * helemaal terug te sturen, en wat iemand anders intussen toevoegde, blijft staan.
     *
     * $turtle is gewone Turtle zonder prefixen. Blank nodes ([ ... ] of _:x) zijn niet toegelaten in een patch.
     */
    public function insert(string $file, string $turtle, string $prefixes): void
    {
        $patch = $prefixes
            ."@prefix solid: <http://www.w3.org/ns/solid/terms#> .\n\n"
            ."_:patch a solid:InsertDeletePatch ;\n"
            ."    solid:inserts {\n"
            .$turtle
            ."    } .\n";

        Http::withHeaders([
            // Zie config/wildfire.php: de pod aanvaardt enkel zijn eigen naam.
            'Host' => config('wildfire.pod_host'),
            'Content-Type' => 'text/n3',
        ])
            ->timeout(15)
            ->withBody($patch, 'text/n3')
            ->patch(rtrim((string) config('wildfire.pod_url'), '/').'/'.$file)
            ->throw();
    }
}
