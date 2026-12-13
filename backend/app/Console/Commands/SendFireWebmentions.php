<?php

namespace App\Console\Commands;

use App\Services\WebmentionSender;
use Illuminate\Console\Command;

// Stuurt de Webmentions van één brand (opnieuw). Bij wildfire:add gebeurt dat vanzelf, dit is voor
// als een site toen niet antwoordde, of om te tonen wat er gebeurt.
// Voorbeeld: php artisan wildfire:send-webmentions WF000201 --dry-run
class SendFireWebmentions extends Command
{
    protected $signature = 'wildfire:send-webmentions
        {code : De code van de brand, bv. WF000201}
        {--dry-run : Zoek enkel het endpoint van elke link en stuur niets}';

    protected $description = 'Stuur een Webmention naar elke pagina waar een brand naar linkt';

    public function handle(WebmentionSender $sender): int
    {
        $code = is_string($this->argument('code')) ? $this->argument('code') : '';

        if (preg_match('/^WF[0-9]{6}$/', $code) !== 1) {
            $this->error('De code moet eruitzien als WF000201.');

            return self::FAILURE;
        }

        $results = $sender->send($code, (bool) $this->option('dry-run'));

        if ($results === []) {
            $this->info("{$code} heeft geen links naar andere sites (of bestaat niet).");

            return self::SUCCESS;
        }

        foreach ($results as $result) {
            $this->line($result['target']);
            $this->line('  endpoint: '.($result['endpoint'] ?? 'geen'));
            $result['sent'] ? $this->info("  {$result['message']}") : $this->warn("  {$result['message']}");
        }

        return self::SUCCESS;
    }
}
