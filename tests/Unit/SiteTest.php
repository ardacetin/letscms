<?php

namespace Tests\Unit;

use App\Site\InvalidSite;
use App\Site\Site;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SiteTest extends TestCase
{
    private string $path;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir().'/sites-'.bin2hex(random_bytes(6));
        $this->define('deneme', ['key' => 'deneme', 'locales' => ['tr', 'en']]);
        $this->define('yanlis-ad', ['key' => 'baska', 'locales' => ['tr']]);
        $this->define('dilsiz', ['key' => 'dilsiz', 'locales' => ['en']]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->path.'/*/site.json') as $file) {
            unlink($file);
            rmdir(dirname($file));
        }

        rmdir($this->path);
    }

    private function define(string $directory, array $definition): void
    {
        mkdir("$this->path/$directory", 0777, true);
        file_put_contents("$this->path/$directory/site.json", json_encode($definition));
    }

    public function test_reads_the_site_of_the_given_key(): void
    {
        $site = new Site('deneme', $this->path);

        $this->assertTrue($site->isValid());
        $this->assertSame(['tr', 'en'], $site->locales());
        $this->assertSame('resources/sites/deneme/theme.css', $site->themeEntry());
    }

    public static function invalidKeys(): array
    {
        return [
            'tanımsız' => [null],
            'boş' => [''],
            'bilinmeyen' => ['yok'],
            'dizin dışına çıkan' => ['../deneme'],
            'büyük harfli' => ['Deneme'],
            'site.json anahtarı farklı' => ['yanlis-ad'],
            'varsayılan dili eksik' => ['dilsiz'],
        ];
    }

    #[DataProvider('invalidKeys')]
    public function test_never_falls_back_to_another_site(?string $key): void
    {
        $site = new Site($key, $this->path);

        $this->assertFalse($site->isValid());
        $this->assertNotEmpty($site->error());

        $this->expectException(InvalidSite::class);
        $site->themeEntry();
    }
}
