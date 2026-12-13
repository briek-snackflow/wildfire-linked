<?php

namespace App\Services;

// Controleert een URL die van buiten komt (een Webmention, een link bij een brand).
class WebUrl
{
    // Een absolute http- of https-URL, zonder tekens die in Turtle tussen < > een probleem geven.
    // Zo kan een URL nooit uit de < > breken en eigen triples in de pod schrijven.
    public static function safe(string $url): bool
    {
        return strlen($url) <= 2000
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && preg_match('#^https?://[A-Za-z0-9\-._~:/?\#\[\]@!$&\'()*+,;=%]+$#', $url) === 1;
    }
}
