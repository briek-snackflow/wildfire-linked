<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Praat met een OSRM-server (Open Source Routing Machine). OSRM kent het wegennet van OpenStreetMap
 * en rekent met het autoprofiel uit hoe lang je over een rit doet.
 *
 * Twee diensten:
 * - table: de rijtijd van elke post naar de brand, in één vraag. Zo vind je de snelste post.
 * - route: de weg zelf van die post naar de brand, als lijn voor de kaart.
 *
 * Een punt is altijd [lengte, breedte], zoals in GeoJSON en WKT.
 */
class Osrm
{
    /**
     * De rijtijd in seconden en de afstand in meter van elk vertrekpunt naar één doel.
     *
     * @param  list<array{float, float}>  $from
     * @param  array{float, float}  $to
     * @return list<array{duration: float|null, distance: float|null}>
     */
    public function table(array $from, array $to): array
    {
        // Het doel staat eerst (index 0), de vertrekpunten erna (1, 2, ...).
        $sources = implode(';', range(1, count($from)));
        $data = $this->get('table', [$to, ...$from], "sources={$sources}&destinations=0&annotations=duration,distance");

        return array_map(fn (int $index) => [
            'duration' => $data['durations'][$index][0] ?? null,
            'distance' => $data['distances'][$index][0] ?? null,
        ], array_keys($from));
    }

    /**
     * De route van een vertrekpunt naar een doel, met de lijn als GeoJSON.
     *
     * @param  array{float, float}  $from
     * @param  array{float, float}  $to
     * @return array{duration: float, distance: float, geometry: array<string, mixed>}
     */
    public function route(array $from, array $to): array
    {
        $route = $this->get('route', [$from, $to], 'overview=full&geometries=geojson')['routes'][0] ?? null;

        if (! is_array($route)) {
            throw new RuntimeException('OSRM vond geen route.');
        }

        return [
            'duration' => (float) $route['duration'],
            'distance' => (float) $route['distance'],
            'geometry' => $route['geometry'],
        ];
    }

    /**
     * @param  list<array{float, float}>  $points
     * @return array<string, mixed>
     */
    private function get(string $service, array $points, string $options): array
    {
        $coordinates = implode(';', array_map(fn (array $point) => sprintf('%.5f,%.5f', $point[0], $point[1]), $points));
        $base = rtrim((string) config('wildfire.osrm_url'), '/');

        $data = Http::withHeaders(['User-Agent' => 'Wildfire Cases Linked (studentenproject)'])
            ->timeout(10)
            ->get("{$base}/{$service}/v1/driving/{$coordinates}?{$options}")
            ->throw()
            ->json();

        if (! is_array($data) || ($data['code'] ?? null) !== 'Ok') {
            throw new RuntimeException('OSRM gaf geen antwoord: '.($data['message'] ?? 'onbekende fout'));
        }

        return $data;
    }
}
