<?php

use App\Services\FireQueryBuilder;

it('makes a query without filters', function () {
    $query = (new FireQueryBuilder)->fires([]);

    expect($query)
        ->toContain('?brand a wf:Wildfire')
        ->toContain('OPTIONAL { ?brand schema:endDate ?end }')
        ->not->toContain('FILTER');
});

it('turns a region code into the URI of the region', function () {
    $query = (new FireQueryBuilder)->fires(['region' => ['flanders', 'brussels']]);

    expect($query)
        ->toContain('schema:containedInPlace+ ?gewest')
        ->toContain('VALUES ?gewest { gewest:vlaanderen gewest:brussel }');
});

it('compares dates on the day itself', function () {
    $query = (new FireQueryBuilder)->fires(['from' => '2025-04-01', 'to' => '2025-04-30']);

    expect($query)
        ->toContain('FILTER (SUBSTR(STR(?start), 1, 10) >= "2025-04-01")')
        ->toContain('FILTER (SUBSTR(STR(?start), 1, 10) <= "2025-04-30")');
});

it('writes an area as a plain number', function () {
    $query = (new FireQueryBuilder)->fires(['min_area' => '0.5', 'max_area' => 10]);

    expect($query)
        ->toContain('FILTER (?ha >= 0.5)')
        ->toContain('FILTER (?ha <= 10)');
});

it('follows the cause tree upwards', function () {
    expect((new FireQueryBuilder)->fires(['cause' => 'menselijk']))
        ->toContain('?brand wf:cause/skos:broader* oorzaak:menselijk .');
});

it('filters on the vegetation', function () {
    expect((new FireQueryBuilder)->fires(['vegetation' => 'heide']))
        ->toContain('?brand wf:vegetation vegetatie:heide .');
});

it('asks the newest fires for a feed, with the same filters as the map', function () {
    $query = (new FireQueryBuilder)->feed(['province' => 'limburg'], 20);

    expect($query)
        ->toContain('?plaats schema:containedInPlace provincie:limburg .')
        ->toContain('ORDER BY DESC(?start)')
        ->toContain('LIMIT 20');
});

it('only gives the causes, not the vegetation, although both are skos:Concepts', function () {
    expect((new FireQueryBuilder)->causes())
        ->toContain('skos:inScheme <https://wildfire.example/oorzaken>');
});

it('asks the whole graph of one fire, each part in its own UNION', function () {
    $query = (new FireQueryBuilder)->brand('WF000042');

    expect($query)
        ->toContain('CONSTRUCT {')
        ->toContain('?brand dct:identifier "WF000042" .')
        ->toContain('owl:sameAs ?wikidata')
        ->toContain('?vermelding schema:mentions ?brand')
        // De auteur van een vermelding heeft een eigen URI, dus ook een eigen deel.
        ->toContain('schema:author ?auteur')
        ->and(substr_count($query, 'UNION'))->toBe(4);
});

it('asks the graph for the drawing: place chain, cause chain and vegetation', function () {
    $query = (new FireQueryBuilder)->graph('WF000042');

    expect($query)
        ->toContain('CONSTRUCT {')
        ->toContain('?brand dct:identifier "WF000042"')
        ->toContain('schema:containedInPlace*')
        ->toContain('skos:broader*')
        // Een UNION-blok kent ?vegetatie van buiten niet, daarom het pad vanaf ?brand.
        ->toContain('?brand wf:vegetation ?begrip .')
        ->not->toContain('BIND (?vegetatie AS ?begrip)');
});

it('asks Wikidata with SERVICE, starting with a required pattern on ?wikidata', function () {
    $query = (new FireQueryBuilder)->wikidata('WF000042');

    expect($query)
        ->toContain('?brand dct:identifier "WF000042"')
        ->toContain('owl:sameAs ?wikidata')
        ->toContain('SERVICE <https://query.wikidata.org/sparql> {')
        ->toContain('LIMIT 1');

    // Het eerste patroon in SERVICE is verplicht. Anders vraagt Comunica het aan heel Wikidata.
    $service = substr($query, strpos($query, 'SERVICE'));
    $first = collect(explode("\n", $service))
        ->map(fn (string $line) => trim($line))
        ->first(fn (string $line) => $line !== '' && ! str_starts_with($line, '#') && ! str_starts_with($line, 'SERVICE'));

    expect($first)->toBe('?wikidata wdt:P1082 ?inwoners .');
});
