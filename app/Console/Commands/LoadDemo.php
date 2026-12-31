<?php

namespace App\Console\Commands;

use App\Site\DemoContent;
use App\Site\Site;
use Illuminate\Console\Command;

class LoadDemo extends Command
{
    protected $signature = 'site:demo {--force : APP_ENV=production iken de çalışır}';

    protected $description = 'Sitenin örnek içeriğini yükler; var olan kayıtlara dokunmaz';

    public function handle(Site $site, DemoContent $demo): int
    {
        $site->ensureValid();

        if (app()->isProduction() && ! $this->option('force')) {
            $this->components->error('Canlı kurulumda örnek içerik yüklenmez. Bilerek istiyorsanız --force kullanın.');

            return self::FAILURE;
        }

        $file = $site->path('demo/content.php');

        if (! is_file($file)) {
            $this->components->warn("Bu sitenin örnek içeriği yok: $file");

            return self::SUCCESS;
        }

        $created = $demo->load(require $file, $site->path('demo/images'));

        foreach ($created as $label => $count) {
            $this->components->twoColumnDetail($label, $count.' yeni kayıt');
        }

        return self::SUCCESS;
    }
}
