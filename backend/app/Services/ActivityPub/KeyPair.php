<?php

namespace App\Services\ActivityPub;

use RuntimeException;

// Het sleutelpaar waarmee we ActivityPub-berichten tekenen (RSA, 2048 bits).
// De publieke sleutel staat in het actor-document, zodat een andere server de handtekening kan
// controleren. De private sleutel blijft in storage/ en komt nooit in git.
// Bestaan de bestanden nog niet, dan maken we ze de eerste keer.
class KeyPair
{
    private ?string $private = null;

    private ?string $public = null;

    public function privateKey(): string
    {
        $this->load();

        return (string) $this->private;
    }

    public function publicKey(): string
    {
        $this->load();

        return (string) $this->public;
    }

    private function load(): void
    {
        if ($this->private !== null) {
            return;
        }

        $path = (string) config('wildfire.activitypub.key_path');

        if (! is_file("{$path}/private.pem")) {
            $this->create($path);
        }

        $this->private = (string) file_get_contents("{$path}/private.pem");
        $this->public = (string) file_get_contents("{$path}/public.pem");
    }

    private function create(string $path): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        if ($key === false || ! openssl_pkey_export($key, $private)) {
            throw new RuntimeException('Het sleutelpaar voor ActivityPub kon niet gemaakt worden.');
        }

        $details = openssl_pkey_get_details($key);

        if (! is_dir($path)) {
            mkdir($path, 0700, true);
        }

        file_put_contents("{$path}/private.pem", $private);
        chmod("{$path}/private.pem", 0600);
        file_put_contents("{$path}/public.pem", $details['key'] ?? '');
    }
}
