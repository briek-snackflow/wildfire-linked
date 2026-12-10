<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

// De filters van het filterpaneel op de kaart (GET /api/v1/fire-cases/geojson).
// Alles is optioneel: zonder filters krijg je alle branden.
// Elke waarde komt later in een SPARQL-query, dus hier laten we enkel door wat we kennen.
// Zo kan niemand eigen SPARQL in de query smokkelen (SPARQL-injectie).
class FireCaseFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // `?region=flanders` en `?region[]=flanders` mogen allebei.
        if ($this->has('region')) {
            $this->merge(['region' => Arr::wrap($this->input('region'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var array<string, array{code: string}> $regions */
        $regions = config('wildfire.regions');

        return [
            'year' => 'integer|between:1800,2100',
            'from' => 'date_format:Y-m-d',
            'to' => 'date_format:Y-m-d|after_or_equal:from',
            'region' => 'array',
            'region.*' => Rule::in(array_column($regions, 'code')),
            'province' => Rule::in(array_keys(config('wildfire.provinces'))),
            'municipality' => Rule::in(array_keys(config('wildfire.municipalities'))),
            // Een oorzaak uit causes.ttl, bv. sigaret of menselijk. Enkel kleine letters, dus veilig in een URI.
            'cause' => 'regex:/^[a-z]+$/',
            'vegetation' => Rule::in(array_keys(config('wildfire.vegetations'))),
            'min_area' => 'numeric|min:0',
            'max_area' => 'numeric|min:0',
        ];
    }
}
