<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\FireQueryBuilder;
use App\Services\SparqlClient;
use Illuminate\Http\JsonResponse;

// De keuzelijsten voor de filters. Ook die komen via SPARQL uit de pod. Het antwoord is telkens { data: [...] }.
// Een id is het laatste stuk van de URI: https://wildfire.example/provincie/limburg heeft id limburg.
class LookupController extends Controller
{
    public function __construct(
        private readonly SparqlClient $sparql,
        private readonly FireQueryBuilder $queries,
    ) {}

    public function provinces(): JsonResponse
    {
        return $this->data(array_map(fn (array $row) => [
            'id' => basename($row['provincie']),
            'name' => $row['naam'],
        ], $this->sparql->select($this->queries->provinces())));
    }

    public function municipalities(): JsonResponse
    {
        return $this->data(array_map(fn (array $row) => [
            'id' => basename($row['gemeente']),
            'name' => $row['naam'],
            'region' => $row['gewest'],
            'province_id' => isset($row['provincie']) ? basename($row['provincie']) : null,
        ], $this->sparql->select($this->queries->municipalities())));
    }

    // De oorzaken met hun bredere oorzaak (parent_id), zo kan de frontend de boom tonen.
    public function causes(): JsonResponse
    {
        return $this->data(array_map(fn (array $row) => [
            'id' => basename($row['oorzaak']),
            'label' => $row['label'],
            'parent_id' => isset($row['breder']) ? basename($row['breder']) : null,
        ], $this->sparql->select($this->queries->causes())));
    }

    // De vegetatie uit vegetation.ttl: heide, bos, duin en veen.
    public function vegetations(): JsonResponse
    {
        return $this->data(array_map(fn (array $row) => [
            'id' => basename($row['vegetatie']),
            'name' => $row['label'],
        ], $this->sparql->select($this->queries->vegetations())));
    }

    /**
     * @param  array<int, mixed>  $rows
     */
    private function data(array $rows): JsonResponse
    {
        return response()->json(['data' => $rows]);
    }
}
