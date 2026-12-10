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
     * Bestaat het bestand nog niet, dan maakt de pod het.
     *
     * $turtle is gewone Turtle zonder prefixen. Blank nodes ([ ... ] of _:x) zijn niet toegelaten in een patch.
     */
    public function insert(string $file, string $turtle, string $prefixes): void
    {
        $this->patch($file, where: '', deletes: '', inserts: $turtle, prefixes: $prefixes);
    }

    /**
     * Een volledige N3 Patch. where zoekt waarden op met variabelen (?titel), deletes verwijdert
     * triples en inserts voegt er toe. De variabelen uit where mag je in deletes en inserts gebruiken.
     * where moet precies één keer passen, anders weigert de pod de patch (409).
     */
    public function patch(string $file, string $where, string $deletes, string $inserts, string $prefixes): void
    {
        $parts = array_filter([
            'solid:where' => $where,
            'solid:deletes' => $deletes,
            'solid:inserts' => $inserts,
        ], fn (string $triples) => trim($triples) !== '');

        $body = implode(" ;\n", array_map(
            fn (string $key, string $triples) => "    {$key} {\n{$triples}\n    }",
            array_keys($parts),
            $parts,
        ));

        $patch = $prefixes
            ."@prefix solid: <http://www.w3.org/ns/solid/terms#> .\n\n"
            ."_:patch a solid:InsertDeletePatch ;\n"
            .$body." .\n";

        Http::withHeaders([
            // Zie config/wildfire.php: de pod aanvaardt enkel zijn eigen naam.
            'Host' => config('wildfire.pod_host'),
        ])
            ->timeout(15)
            ->withBody($patch, 'text/n3')
            ->patch(rtrim((string) config('wildfire.pod_url'), '/').'/'.$file)
            ->throw();
    }
}
