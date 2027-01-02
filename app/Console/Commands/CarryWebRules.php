<?php

namespace App\Console\Commands;

use App\Install\WebRules;
use Illuminate\Console\Command;

/** "site" betiği sürüm geçişinde çağırır: hosting panelinin eski sürümdeki .htaccess satırları yenisine taşınır. */
class CarryWebRules extends Command
{
    protected $signature = 'site:web-rules {previous : Çalışan sürümün .htaccess dosyası}';

    protected $description = 'Hosting panelinin .htaccess satırlarını bu sürüme taşır';

    public function handle(): int
    {
        $file = public_path('.htaccess');
        $rules = (string) file_get_contents($file);
        $previous = (string) $this->argument('previous');

        return ! is_file($previous) || WebRules::write($file, $rules, (string) file_get_contents($previous)) ? self::SUCCESS : self::FAILURE;
    }
}
