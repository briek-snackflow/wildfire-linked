<?php

use App\Services\MentionParser;

// MentionParser: wat halen we met microformats uit de pagina van iemand anders?

const BLOG = 'https://blog.example/2026/heidebrand';
const FIRE = 'http://localhost:5180/brand/WF000042';

function parseMention(string $html): array
{
    return (new MentionParser)->parse($html, BLOG, FIRE, true);
}

it('reads a full h-entry with an author h-card', function () {
    $mention = parseMention(<<<'HTML'
        <html><head><title>Mijn blog</title></head><body>
        <article class="post h-entry">
          <h1 class="p-name">Rook boven de heide</h1>
          <p class="p-author h-card">
            <img class="u-photo" src="https://cdn.example/jan.jpg" alt="Foto van Jan">
            <a class="p-name u-url" href="https://jan.example/">Jan Peeters</a>
          </p>
          <time class="dt-published" datetime="2026-12-09 18:00:00+0100">9 december</time>
          <p class="p-summary">Gisteren brandde de heide. </p>
          <div class="e-content">De lange tekst met <a href="http://localhost:5180/brand/WF000042">een link</a>.</div>
        </article></body></html>
        HTML);

    expect($mention)->toBe([
        'title' => 'Rook boven de heide',
        // p-summary gaat voor op e-content.
        'summary' => 'Gisteren brandde de heide.',
        'published' => '2026-12-09T18:00:00+01:00',
        'permalink' => null,
        'author' => ['name' => 'Jan Peeters', 'url' => 'https://jan.example/', 'photo' => 'https://cdn.example/jan.jpg'],
    ]);
});

it('does not take the name of the author for the title of the entry', function () {
    $mention = parseMention(<<<'HTML'
        <html><head><title>Notitie op mijn blog</title></head><body><div class="h-entry">
          <span class="p-author h-card"><span class="p-name">Jan</span></span>
          <div class="e-content">Kort bericht over <a href="http://localhost:5180/brand/WF000042">de brand</a>.</div>
        </div></body></html>
        HTML);

    // Het bericht heeft zelf geen p-name, dus de <title> van de pagina is de titel.
    expect($mention['title'])->toBe('Notitie op mijn blog')
        ->and($mention['summary'])->toBe('Kort bericht over de brand.')
        ->and($mention['author'])->toBe(['name' => 'Jan', 'url' => null, 'photo' => null]);
});

it('falls back to the title or the first h1 without an h-entry', function (string $html, string $title) {
    expect(parseMention($html))->toBe(['title' => $title, 'summary' => null, 'published' => null, 'permalink' => null, 'author' => null]);
})->with([
    'title' => ['<html><head><title> Heidebrand  in
        Genk </title></head><body><h1>Iets anders</h1></body></html>', 'Heidebrand in Genk'],
    'h1' => ['<html><body><h1>Brand <em>gezien</em></h1></body></html>', 'Brand gezien'],
    'nothing' => ['<html><body><p>Geen titel</p></body></html>', 'blog.example'],
]);

it('cuts the snippet at 280 characters and keeps it plain text', function () {
    $long = str_repeat('heide ', 100);
    $mention = parseMention('<div class="h-entry"><div class="e-content"><script>alert(1)</script><p onclick="x()">'.$long.'</p><style>p{}</style></div></div>');

    expect(mb_strlen($mention['summary']))->toBeLessThanOrEqual(280)
        ->and($mention['summary'])->toEndWith('…')
        ->and($mention['summary'])->not->toContain('alert')
        ->and($mention['summary'])->not->toContain('p{}');
});

it('never lets HTML through, also not when the page escapes it', function () {
    $mention = parseMention(<<<'HTML'
        <div class="h-entry">
          <h1 class="p-name">Titel &lt;script&gt;alert(1)&lt;/script&gt;</h1>
          <p class="p-summary">Tekst &lt;img src=x onerror=alert(1)&gt; en <b>vet</b></p>
          <span class="p-author h-card">&lt;b&gt;Jan&lt;/b&gt;</span>
        </div>
        HTML);

    expect($mention['title'])->toBe('Titel alert(1)')
        ->and($mention['summary'])->toBe('Tekst en vet')
        ->and($mention['author']['name'])->toBe('Jan');
});

it('only keeps http and https addresses for the author', function () {
    $mention = parseMention(<<<'HTML'
        <div class="h-entry">
          <a class="p-author h-card" href="javascript:alert(1)"><img src="data:image/png;base64,AAAA" alt=""> Jan</a>
        </div>
        HTML);

    expect($mention['author'])->toBe(['name' => 'Jan', 'url' => null, 'photo' => null]);
});

it('never gives an address that could break out of the < > in Turtle', function () {
    $mention = parseMention('<div class="h-entry"><a class="p-author h-card" href="https://jan.example/> . <x> <y> <z">Jan</a></div>');

    // De vreemde tekens zijn gecodeerd (%3E in plaats van >), dus de URL blijft binnen de < >.
    expect($mention['author']['url'])->toBe('https://jan.example/%3E%20.%20%3Cx%3E%20%3Cy%3E%20%3Cz');
});

it('makes relative addresses absolute against the source', function () {
    $mention = parseMention(<<<'HTML'
        <div class="h-entry">
          <a class="p-author h-card" href="/over-mij"><img src="../foto/jan.jpg" alt="Jan Peeters"></a>
          <a class="u-url" href="heidebrand-deel-2">link</a>
        </div>
        HTML);

    expect($mention['author'])->toBe(['name' => 'Jan Peeters', 'url' => 'https://blog.example/over-mij', 'photo' => 'https://blog.example/foto/jan.jpg'])
        ->and($mention['permalink'])->toBe('https://blog.example/2026/heidebrand-deel-2');
});

it('ignores a u-url on another site or the same as the source', function (string $href) {
    expect(parseMention('<div class="h-entry"><a class="u-url" href="'.$href.'">link</a></div>')['permalink'])->toBeNull();
})->with([
    'other site' => ['https://krant.example/artikel'],
    'the source itself' => [BLOG],
]);

it('takes a p-author without h-card as a name or as a link', function (string $html, array $author) {
    expect(parseMention('<div class="h-entry">'.$html.'</div>')['author'])->toBe($author);
})->with([
    'text' => ['<span class="p-author">Jan Peeters</span>', ['name' => 'Jan Peeters', 'url' => null, 'photo' => null]],
    'link' => ['<a class="p-author" href="https://jan.example/">Jan</a>', ['name' => 'Jan', 'url' => 'https://jan.example/', 'photo' => null]],
]);

it('falls back to an h-card on the page when the entry has no author', function () {
    $mention = parseMention(<<<'HTML'
        <header><a class="h-card" href="https://jan.example/"><img src="/jan.png" alt=""> Jan van de blog</a></header>
        <article class="h-entry"><h1 class="p-name">Titel</h1></article>
        HTML);

    expect($mention['author'])->toBe(['name' => 'Jan van de blog', 'url' => 'https://jan.example/', 'photo' => 'https://blog.example/jan.png']);
});

it('falls back to rel=author when there is no h-card at all', function () {
    $mention = parseMention('<html><head><title>Blog</title><link rel="me AUTHOR" href="/over"></head><body></body></html>');

    // Een <link> heeft geen tekst, dus de naam van de site is de naam.
    expect($mention['author'])->toBe(['name' => 'blog.example', 'url' => 'https://blog.example/over', 'photo' => null]);
});

it('picks the entry that links to the fire when a page has several', function () {
    $mention = parseMention(<<<'HTML'
        <div class="h-feed">
          <article class="h-entry"><h2 class="p-name">Over katten</h2></article>
          <article class="h-entry"><h2 class="p-name">Over de brand</h2><a href="http://localhost:5180/brand/WF000042">brand</a></article>
        </div>
        HTML);

    expect($mention['title'])->toBe('Over de brand');
});

it('ignores a date that is no date', function (string $value, ?string $expected) {
    expect(parseMention('<div class="h-entry"><time class="dt-published" datetime="'.$value.'">x</time></div>')['published'])->toBe($expected);
})->with([
    ['tomorrow', null],
    ['2026-13-45', null],
    ['2026-12-09', '2026-12-09T00:00:00+00:00'],
    ['2026-12-09T18:00:00Z', '2026-12-09T18:00:00+00:00'],
]);

it('knows a real link from a loose address', function () {
    $parser = new MentionParser;

    expect($parser->linksTo('<a href="'.FIRE.'">x</a>', FIRE, true))->toBeTrue()
        ->and($parser->linksTo('<img src="'.FIRE.'">', FIRE, true))->toBeTrue()
        ->and($parser->linksTo('<p>'.FIRE.'</p>', FIRE, true))->toBeFalse()
        ->and($parser->linksTo('<!-- <a href="'.FIRE.'">x</a> -->', FIRE, true))->toBeFalse()
        ->and($parser->linksTo('<a href="'.FIRE.'0">x</a>', FIRE, true))->toBeFalse()
        ->and($parser->linksTo('Zie '.FIRE, FIRE, false))->toBeTrue();
});
