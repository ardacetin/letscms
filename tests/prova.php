<?php

/**
 * Kurulum provası: müşteriye giden web paketini, sunucudaki düzeniyle boş bir veritabanına kurar.
 *
 *   DB_HOST=… DB_DATABASE=…_test DB_USERNAME=… DB_PASSWORD=… php tests/prova.php dist/<site>-<sürüm>-web.zip
 *
 * Adı "_test" ile biten veritabanının BÜTÜN tablolarını siler. Ağ erişimi gerekmez.
 */
const HOST = 'prova.example.test';
// Paylaşımlı hostinglerde kapalı olan işlevler.
const DISABLED = 'system,exec,shell_exec,passthru,symlink,link,popen,proc_open,dl,chgrp,mb_send_mail,set_time_limit,disk_free_space,show_source,putenv';

$package = realpath($argv[1] ?? '') ?: stop('Web paketi bulunamadı.');
[$host, $name, $user, $password] = array_map(fn (string $key) => (string) getenv($key), ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD']);
str_ends_with($name, '_test') && $password !== '' || stop('DB_DATABASE "_test" ile bitmeli, DB_PASSWORD boş olmamalıdır.');

$pdo = new PDO("mysql:host=$host;dbname=$name", $user, $password);
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach ($pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $table) {
    $pdo->exec("DROP TABLE `$table`");
}

$root = sys_get_temp_dir().'/prova-'.bin2hex(random_bytes(6));
$app = "$root/uygulama";
$web = "$root/public_html";
mkdir($root);
$zip = new ZipArchive;
$zip->open($package) === true && $zip->extractTo($root) || stop('Paket açılamadı.');

// Yönetici yalnızca veritabanı alanlarını doldurur; APP_KEY ve APP_URL boş kalır.
$env = (string) file_get_contents("$app/.env.example");
foreach (['DB_HOST' => $host, 'DB_DATABASE' => $name, 'DB_USERNAME' => $user, 'DB_PASSWORD' => $password] as $key => $value) {
    $env = preg_replace("/^$key=.*$/m", "$key=$value", $env);
}
file_put_contents("$app/.env", $env);

// cPanel, PHP sürümünü web kökündeki .htaccess dosyasına yazar; paket o dosyayı taşımaz.
check('Paket hostingin .htaccess dosyasını ezmez', ! file_exists("$web/.htaccess") && is_file("$app/.htaccess"));
$handler = "# php -- BEGIN cPanel-generated handler\nAddHandler application/x-httpd-ea-php84 .php\n# php -- END";
file_put_contents("$web/.htaccess", "$handler\n");

// PHP'nin sunucusu HTTPS bilmez; hostingdeki gibi gösterilir.
file_put_contents("$root/yonlendir.php", '<?php
$file = __DIR__."/public_html".parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
if (is_file($file) && ! str_ends_with($file, ".php")) { return false; }
// Hostinger CDN\'i uzantısı görsel olan adresin sorgu kısmını siler.
if (preg_match("/\.(jpe?g|png|gif)$/i", $file)) { $_GET = []; $_SERVER["QUERY_STRING"] = ""; $_SERVER["REQUEST_URI"] = strtok($_SERVER["REQUEST_URI"], "?"); }
$_SERVER = ["HTTPS" => "on", "SERVER_PORT" => 443, "SCRIPT_NAME" => "/index.php", "SCRIPT_FILENAME" => __DIR__."/public_html/index.php"] + $_SERVER;
require __DIR__."/public_html/index.php";');

$clean = ['PATH' => (string) getenv('PATH'), 'HOME' => $root];
$php = [PHP_BINARY, '-d', 'disable_functions='.DISABLED];
$port = random_int(20000, 40000);
$server = proc_open([...$php, '-S', "127.0.0.1:$port", '-t', $web, "$root/yonlendir.php"], [1 => ['file', '/dev/null', 'w'], 2 => ['file', "$root/sunucu.log", 'w']], $pipes, $root, $clean);

register_shutdown_function(function () use ($server, $root, $app) {
    proc_terminate($server);
    foreach (glob("$app/storage/logs/*.log") ?: [] as $log) {
        fwrite(STDERR, substr((string) file_get_contents($log), 0, 2000)."\n");
    }
    exec('rm -rf '.escapeshellarg($root));
});

for ($try = 0; $try < 50 && ! @fsockopen('127.0.0.1', $port); $try++) {
    usleep(100_000);
}

$cookies = [];
$request = function (string $path, ?array $form = null) use ($port, &$cookies): array {
    $headers = ['Host: '.HOST, 'Accept-Language: tr', 'Cookie: '.implode('; ', array_map(fn ($key, $value) => "$key=$value", array_keys($cookies), $cookies))];
    $curl = curl_init("http://127.0.0.1:$port$path");
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 120, CURLOPT_PROXY => '']);
    $form === null || curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($form));
    [$head, $body] = explode("\r\n\r\n", (string) curl_exec($curl), 2) + ['', ''];
    preg_match_all('/^set-cookie: ([^=]+)=([^;]*)/mi', $head, $found, PREG_SET_ORDER);
    foreach ($found as [, $key, $value]) {
        $cookies[$key] = $value;
    }

    return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), $head, $body];
};
$artisan = function (string ...$arguments) use ($php, $app, $clean): array {
    $process = proc_open([...$php, 'artisan', ...$arguments], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes, $app, $clean);
    $output = (string) stream_get_contents($pipes[1]);

    return [proc_close($process), $output];
};

[$code, $head] = $request('/');
check('İlk istek kurulum ekranına gider', $code === 302 && preg_match('#^location: https://'.HOST.'/kurulum\r?$#mi', $head), "$code\n$head");

$rules = (string) file_get_contents("$web/.htaccess");
check('Kurallar hostingin satırlarının yanına eklenir', str_starts_with($rules, $handler) && str_contains($rules, 'RewriteRule ^ index.php [L]'), $rules);

[$code, , $body] = $request('/kurulum');
check('Sunucu denetimi geçer, form açılır', $code === 200 && preg_match('/name="_token" value="([^"]+)"/', $body, $token), $code.' '.strip_tags($body));

$secret = bin2hex(random_bytes(12)).'a1';
[$code, , $body] = $request('/kurulum', [
    '_token' => $token[1], 'site_name' => 'Prova', 'name' => 'Prova', 'email' => 'prova@example.test',
    'password' => $secret, 'password_confirmation' => $secret, 'database_password' => $password,
]);
check('Form siteyi kurar', $code === 200 && str_contains($body, 'Kurulum tamamlandı'), $code.' '.strip_tags($body));
check('Kurulum ekranı kalkar', $request('/kurulum')[0] === 404);
check('Panel girişi açılır', $request('/admin/login')[0] === 200);

[$code, $output] = $artisan('site:demo', '--force');
check('Komut satırı çalışır (site:demo)', $code === 0, $output);
[$code, $output] = $artisan('site:check');
check('site:check hata vermez', $code === 0, $output);
check('Komutlar web kökünü doğru bulur', ! is_dir("$app/public"), 'uygulama/public oluşmuş');

[$code, , $body] = $request('/');
preg_match_all('#https://'.preg_quote(HOST).'(/img/[^"\s]+)#', html_entity_decode($body), $images);
check('Ana sayfa görselleriyle açılır', $code === 200 && $images[1] !== [], (string) $code);
foreach (array_slice(array_unique($images[1]), 0, 6) as $image) {
    [$code, $head] = $request($image);
    check('  '.strtok($image, '?'), $code === 200 && stripos($head, 'content-type: image/') !== false, (string) $code);
}

check('Günlükte hata yok', (glob("$app/storage/logs/*.log") ?: []) === []);
echo "Prova tamam.\n";

function check(string $label, mixed $ok, string $detail = ''): void
{
    echo ($ok ? 'TAMAM ' : 'HATA  ').$label."\n";
    $ok || stop(trim((string) preg_replace('/\s*\n\s*/', "\n", $detail)));
}

function stop(string $message): never
{
    fwrite(STDERR, substr($message, 0, 3000)."\n");
    exit(1);
}
