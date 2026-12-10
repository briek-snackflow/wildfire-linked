<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->path = storage_path('framework/testing/data');
    File::deleteDirectory($this->path);
});

afterEach(function () {
    File::deleteDirectory($this->path);
});

it('writes the places and the fires as Turtle', function () {
    $this->artisan('wildfire:generate', ['--count' => 20, '--path' => $this->path])->assertSuccessful();

    $fires = File::get("{$this->path}/fires.ttl");

    expect(substr_count($fires, 'a wf:Wildfire'))->toBe(20)
        ->and($fires)->toContain('brand:WF000020 a wf:Wildfire')
        ->and(File::get("{$this->path}/places.ttl"))->toContain('gem:genk a schema:AdministrativeArea');
});

it('gives the same fires for the same seed', function () {
    $this->artisan('wildfire:generate', ['--count' => 20, '--path' => $this->path]);
    $first = File::get("{$this->path}/fires.ttl");

    $this->artisan('wildfire:generate', ['--count' => 20, '--path' => $this->path]);

    expect(File::get("{$this->path}/fires.ttl"))->toBe($first);
});

it('only uses causes that exist in causes.ttl', function () {
    $causes = File::get(base_path('../data/causes.ttl'));

    foreach (array_keys(config('wildfire.causes')) as $cause) {
        expect($causes)->toContain("oorzaak:{$cause} a skos:Concept");
    }
});

it('only uses vegetation that exists in vegetation.ttl', function () {
    $vegetation = File::get(base_path('../data/vegetation.ttl'));

    foreach (array_keys(config('wildfire.vegetations')) as $slug) {
        expect($vegetation)->toContain("vegetatie:{$slug} a skos:Concept");
    }

    foreach (config('wildfire.municipalities') as $municipality) {
        expect(array_diff($municipality['vegetations'], array_keys(config('wildfire.vegetations'))))->toBe([]);
    }
});

it('gives every fire a vegetation and a geometry with its own URI', function () {
    $this->artisan('wildfire:generate', ['--count' => 5, '--path' => $this->path]);

    $fires = File::get("{$this->path}/fires.ttl");

    expect(substr_count($fires, 'wf:vegetation vegetatie:'))->toBe(5)
        ->and($fires)->toContain('geo:hasGeometry geometrie:WF000001 ;')
        ->and($fires)->toContain('geometrie:WF000001 a geo:Geometry ;')
        ->and($fires)->not->toContain('[');
});
