<?php

// Instellingen voor de fictieve data. php artisan wildfire:generate leest dit bestand.

return [

    // Alle URI's beginnen hiermee. example is een domein dat nooit echt bestaat, dus het is duidelijk fictief.
    'base_uri' => 'https://wildfire.example/',

    // De map met de Turtle-bestanden. In Docker is dat /data (zie docker-compose.yml).
    'data_path' => env('WILDFIRE_DATA_PATH', base_path('../data')),

    // Waar de SPARQL-query's naartoe gaan: Comunica, dat de bestanden in de Solid pod leest.
    'sparql_endpoint' => env('SPARQL_ENDPOINT', 'http://localhost:3071/sparql'),

    // De map in de Solid pod met de Turtle-bestanden. php artisan wildfire:add schrijft hierin.
    'pod_url' => env('POD_URL', 'http://localhost:3070/wildfire/'),

    // De pod aanvaardt enkel adressen die beginnen met zijn basis-URL (http://localhost:3070/).
    // Vanuit Docker heet hij solid, dus sturen we de naam localhost:3070 mee in de Host-header.
    'pod_host' => env('POD_HOST', 'localhost:3070'),

    // Waar de kaart draait. De links in de RSS-feeds wijzen hiernaar.
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5180'),

    // De gewesten, met hun code in de frontend.
    'regions' => [
        'vlaanderen' => ['name' => 'Vlaanderen', 'code' => 'flanders'],
        'wallonie' => ['name' => 'Wallonië', 'code' => 'wallonia'],
        'brussel' => ['name' => 'Brussel', 'code' => 'brussels'],
    ],

    'provinces' => [
        'antwerpen' => ['name' => 'Antwerpen', 'region' => 'vlaanderen'],
        'limburg' => ['name' => 'Limburg', 'region' => 'vlaanderen'],
        'vlaams-brabant' => ['name' => 'Vlaams-Brabant', 'region' => 'vlaanderen'],
        'oost-vlaanderen' => ['name' => 'Oost-Vlaanderen', 'region' => 'vlaanderen'],
        'west-vlaanderen' => ['name' => 'West-Vlaanderen', 'region' => 'vlaanderen'],
        'henegouwen' => ['name' => 'Henegouwen', 'region' => 'wallonie'],
        'luik' => ['name' => 'Luik', 'region' => 'wallonie'],
        'luxemburg' => ['name' => 'Luxemburg', 'region' => 'wallonie'],
        'namen' => ['name' => 'Namen', 'region' => 'wallonie'],
        'waals-brabant' => ['name' => 'Waals-Brabant', 'region' => 'wallonie'],
    ],

    // Een kleine keuze gemeenten met natuur. lon en lat is ongeveer het midden van de gemeente.
    // weight: hoe vaak er een brand valt (Kempen en Limburg vaker, zoals in het echt).
    // vegetations: wat er in die gemeente kan branden (zie vegetations hieronder).
    // Een gemeente in Brussel heeft geen provincie, dan staat er 'region'.
    'municipalities' => [
        'kalmthout' => ['name' => 'Kalmthout', 'province' => 'antwerpen', 'lon' => 4.47, 'lat' => 51.38, 'weight' => 3, 'vegetations' => ['heide', 'bos']],
        'brecht' => ['name' => 'Brecht', 'province' => 'antwerpen', 'lon' => 4.64, 'lat' => 51.35, 'weight' => 2, 'vegetations' => ['heide', 'bos']],
        'mol' => ['name' => 'Mol', 'province' => 'antwerpen', 'lon' => 5.12, 'lat' => 51.19, 'weight' => 3, 'vegetations' => ['heide', 'bos']],
        'retie' => ['name' => 'Retie', 'province' => 'antwerpen', 'lon' => 5.08, 'lat' => 51.27, 'weight' => 2, 'vegetations' => ['heide', 'bos']],
        'balen' => ['name' => 'Balen', 'province' => 'antwerpen', 'lon' => 5.17, 'lat' => 51.17, 'weight' => 2, 'vegetations' => ['heide']],
        'herentals' => ['name' => 'Herentals', 'province' => 'antwerpen', 'lon' => 4.83, 'lat' => 51.18, 'weight' => 1, 'vegetations' => ['bos']],
        'genk' => ['name' => 'Genk', 'province' => 'limburg', 'lon' => 5.50, 'lat' => 50.96, 'weight' => 3, 'vegetations' => ['heide', 'bos']],
        'lommel' => ['name' => 'Lommel', 'province' => 'limburg', 'lon' => 5.31, 'lat' => 51.23, 'weight' => 3, 'vegetations' => ['heide', 'bos']],
        'hechtel-eksel' => ['name' => 'Hechtel-Eksel', 'province' => 'limburg', 'lon' => 5.37, 'lat' => 51.13, 'weight' => 3, 'vegetations' => ['heide']],
        'leopoldsburg' => ['name' => 'Leopoldsburg', 'province' => 'limburg', 'lon' => 5.26, 'lat' => 51.12, 'weight' => 2, 'vegetations' => ['heide']],
        'houthalen-helchteren' => ['name' => 'Houthalen-Helchteren', 'province' => 'limburg', 'lon' => 5.38, 'lat' => 51.03, 'weight' => 2, 'vegetations' => ['heide', 'bos']],
        'zonhoven' => ['name' => 'Zonhoven', 'province' => 'limburg', 'lon' => 5.37, 'lat' => 50.99, 'weight' => 2, 'vegetations' => ['heide', 'bos']],
        'maasmechelen' => ['name' => 'Maasmechelen', 'province' => 'limburg', 'lon' => 5.69, 'lat' => 50.97, 'weight' => 2, 'vegetations' => ['heide', 'bos']],
        'peer' => ['name' => 'Peer', 'province' => 'limburg', 'lon' => 5.45, 'lat' => 51.13, 'weight' => 1, 'vegetations' => ['heide']],
        'diest' => ['name' => 'Diest', 'province' => 'vlaams-brabant', 'lon' => 5.05, 'lat' => 50.99, 'weight' => 1, 'vegetations' => ['bos']],
        'aarschot' => ['name' => 'Aarschot', 'province' => 'vlaams-brabant', 'lon' => 4.84, 'lat' => 50.98, 'weight' => 1, 'vegetations' => ['bos']],
        'tervuren' => ['name' => 'Tervuren', 'province' => 'vlaams-brabant', 'lon' => 4.52, 'lat' => 50.82, 'weight' => 1, 'vegetations' => ['bos']],
        'wachtebeke' => ['name' => 'Wachtebeke', 'province' => 'oost-vlaanderen', 'lon' => 3.87, 'lat' => 51.17, 'weight' => 1, 'vegetations' => ['bos']],
        'de-panne' => ['name' => 'De Panne', 'province' => 'west-vlaanderen', 'lon' => 2.59, 'lat' => 51.10, 'weight' => 1, 'vegetations' => ['duin']],
        'koksijde' => ['name' => 'Koksijde', 'province' => 'west-vlaanderen', 'lon' => 2.65, 'lat' => 51.12, 'weight' => 1, 'vegetations' => ['duin']],
        'watermaal-bosvoorde' => ['name' => 'Watermaal-Bosvoorde', 'region' => 'brussel', 'lon' => 4.41, 'lat' => 50.80, 'weight' => 1, 'vegetations' => ['bos']],
        'chimay' => ['name' => 'Chimay', 'province' => 'henegouwen', 'lon' => 4.32, 'lat' => 50.05, 'weight' => 1, 'vegetations' => ['bos']],
        'spa' => ['name' => 'Spa', 'province' => 'luik', 'lon' => 5.86, 'lat' => 50.49, 'weight' => 1, 'vegetations' => ['bos']],
        'waimes' => ['name' => 'Waimes', 'province' => 'luik', 'lon' => 6.11, 'lat' => 50.41, 'weight' => 2, 'vegetations' => ['veen']],
        'malmedy' => ['name' => 'Malmedy', 'province' => 'luik', 'lon' => 6.03, 'lat' => 50.43, 'weight' => 1, 'vegetations' => ['veen', 'bos']],
        'bouillon' => ['name' => 'Bouillon', 'province' => 'luxemburg', 'lon' => 5.07, 'lat' => 49.79, 'weight' => 1, 'vegetations' => ['bos']],
        'bastogne' => ['name' => 'Bastenaken', 'province' => 'luxemburg', 'lon' => 5.72, 'lat' => 50.00, 'weight' => 1, 'vegetations' => ['bos']],
        'couvin' => ['name' => 'Couvin', 'province' => 'namen', 'lon' => 4.49, 'lat' => 50.05, 'weight' => 1, 'vegetations' => ['bos']],
        'ottignies' => ['name' => 'Ottignies-Louvain-la-Neuve', 'province' => 'waals-brabant', 'lon' => 4.61, 'lat' => 50.67, 'weight' => 1, 'vegetations' => ['bos']],
    ],

    // De oorzaken die de generator kiest, met hoe vaak. Ze moeten bestaan in data/causes.ttl.
    'causes' => [
        'sigaret' => 4,
        'kampvuur' => 3,
        'opzet' => 2,
        'militair' => 1,
        'bliksem' => 1,
        'onbekend' => 4,
    ],

    // De vegetatie: wat er brandt. Ze moet bestaan in data/vegetation.ttl.
    // name: voor de titel van de RSS-feed. fire: hoe een brand op die vegetatie heet.
    'vegetations' => [
        'heide' => ['name' => 'Heide', 'fire' => 'Heidebrand'],
        'bos' => ['name' => 'Bos', 'fire' => 'Bosbrand'],
        'duin' => ['name' => 'Duinen', 'fire' => 'Duinbrand'],
        'veen' => ['name' => 'Veen', 'fire' => 'Veenbrand'],
    ],

    // Hoeveel branden er in een RSS-feed staan: de nieuwste.
    'feed_size' => 20,

    // Waar de RSS-feeds komen. In public/ kan de webserver ze rechtstreeks geven, zonder PHP.
    'feed_path' => env('WILDFIRE_FEED_PATH', public_path('feeds')),

];
