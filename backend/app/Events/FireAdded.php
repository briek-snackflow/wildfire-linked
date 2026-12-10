<?php

namespace App\Events;

use Illuminate\Foundation\Events\Dispatchable;

// Er is een brand bijgekomen in de pod. Wie daarop moet reageren, luistert naar dit event.
// Zo hoeft wildfire:add niet te weten dat er feeds bestaan: het meldt enkel wat er gebeurde.
class FireAdded
{
    use Dispatchable;

    public function __construct(
        public readonly string $code,
        public readonly string $municipality,
        public readonly string $vegetation,
    ) {}
}
