<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * bin/site yedek alırken mysqldump için geçici bağlantı dosyası yazar. Parola
 * komut satırında görünmez. PHP süreç işlevleri kimi hostinglerde kapalı olduğu
 * için dökümü PHP değil betik çalıştırır.
 */
class WriteDatabaseOptions extends Command
{
    protected $signature = 'site:db-options {file : Var olan, yalnızca sahibinin okuyabildiği dosya}';

    protected $description = 'mysqldump bağlantı dosyasını yazar ve veritabanı adını basar';

    protected $hidden = true;

    public function handle(): int
    {
        $file = (string) $this->argument('file');

        if (! is_file($file) || (fileperms($file) & 0077) !== 0) {
            $this->components->error('Dosya yok veya başkaları okuyabiliyor.');

            return self::FAILURE;
        }

        $config = DB::connection()->getConfig();
        $quote = fn (mixed $value) => '"'.addcslashes((string) $value, '"\\').'"';
        $address = blank($config['unix_socket'] ?? null)
            ? ['host='.$quote($config['host']), 'port='.(int) $config['port']]
            : ['socket='.$quote($config['unix_socket'])];

        file_put_contents($file, implode("\n", [
            '[client]', 'user='.$quote($config['username']), 'password='.$quote($config['password']), ...$address,
        ])."\n");
        $this->output->write($config['database']);

        return self::SUCCESS;
    }
}
