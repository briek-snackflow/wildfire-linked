<?php

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['wildfire.frontend_url' => 'http://localhost:5180']);

    // Comunica nadoen: de SELECT zegt dat de brand bestaat, de CONSTRUCT geeft wat Turtle terug.
    Http::fake(function (Request $request) {
        if (str_contains($request['query'], 'CONSTRUCT')) {
            return Http::response('<https://wildfire.example/brand/WF000042> a <https://wildfire.example/def#Wildfire> .');
        }

        $rows = str_contains($request['query'], '"WF999999"') ? [] : [['name' => ['value' => 'Heidebrand']]];

        return Http::response(['results' => ['bindings' => $rows]]);
    });
});

it('gives Turtle to a program that asks for it', function () {
    $this->get('/brand/WF000042', ['Accept' => 'text/turtle'])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/turtle; charset=UTF-8')
        ->assertHeader('Vary', 'Accept')
        ->assertSee('<https://wildfire.example/brand/WF000042> a', false);

    // Comunica moet de triples in hetzelfde formaat geven.
    Http::assertSent(fn (Request $request) => str_contains($request['query'], 'CONSTRUCT')
        && $request->header('Accept') === ['text/turtle']);
});

it('asks Comunica for JSON-LD or N-Triples when the program wants that', function (string $format) {
    $this->get('/brand/WF000042', ['Accept' => $format])
        ->assertOk()
        ->assertHeader('Content-Type', "{$format}; charset=UTF-8");

    Http::assertSent(fn (Request $request) => $request->header('Accept') === [$format]);
})->with(['application/ld+json', 'application/n-triples']);

it('gives Turtle when the client accepts anything', function () {
    $this->get('/brand/WF000042', ['Accept' => '*/*'])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/turtle; charset=UTF-8');
});

it('sends a browser to the page with 303 See Other', function () {
    $this->get('/brand/WF000042', ['Accept' => 'text/html,application/xhtml+xml'])
        ->assertStatus(303)
        ->assertRedirect('http://localhost:5180/brand/WF000042');

    Http::assertNothingSent();
});

it('tells where to send a Webmention', function () {
    $this->get('/brand/WF000042', ['Accept' => 'text/turtle'])
        ->assertHeader('Link', '<http://localhost:5180/api/webmention>; rel="webmention"');
});

it('says that an unknown fire does not exist', function () {
    $this->get('/brand/WF999999', ['Accept' => 'text/turtle'])->assertNotFound();
});

it('only knows codes like WF000042', function () {
    $this->get('/brand/genk', ['Accept' => 'text/turtle'])->assertNotFound();

    Http::assertNothingSent();
});
