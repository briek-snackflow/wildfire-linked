<?php

namespace App\Services;

// Zoekt de IP-adressen van een hostnaam op (DNS). Een eigen klasse, zodat een test kan doen alsof
// een naam naar een bepaald adres wijst.
class HostResolver
{
    /**
     * @return list<string>
     */
    public function ips(string $host): array
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        return gethostbynamel($host) ?: [];
    }
}
