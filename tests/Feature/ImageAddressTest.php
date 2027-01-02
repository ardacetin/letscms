<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use ImageService;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** ".jpg" ile biten adresin sorgusunu silen CDN ve nginx arkasında görseller açılmalı. */
class ImageAddressTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/gorsel-'.bin2hex(random_bytes(6));
        File::ensureDirectoryExists($this->directory.'/deneme');
        UploadedFile::fake()->image('foto.jpg', 600, 400)->move($this->directory.'/deneme', 'foto.jpg');
        config(['twill.glide.source' => $this->directory, 'twill.glide.cache' => $this->directory]);
        $this->app->forgetInstance('imageService');
        ImageService::clearResolvedInstances();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    #[Test]
    public function no_address_ends_with_an_image_extension(): void
    {
        $id = 'deneme/foto.jpg';

        foreach ([ImageService::getUrl($id, ['w' => 300]), ImageService::getRawUrl($id), ImageService::getCmsUrl($id, ['h' => 256]), ImageService::getSocialUrl($id), ImageService::getLQIPUrl($id), ImageService::getUrlWithCrop($id, ['crop_w' => 300, 'crop_h' => 300, 'crop_x' => 0, 'crop_y' => 0])] as $url) {
            $this->assertSame('/img/deneme/foto.jpg/gorsel', parse_url($url, PHP_URL_PATH));
            $this->assertStringStartsWith('image/', (string) $this->get($url)->assertOk()->headers->get('Content-Type'));
        }
    }

    #[Test]
    public function old_addresses_still_open_and_the_signature_is_still_required(): void
    {
        $url = ImageService::getUrl('deneme/foto.jpg', ['w' => 300]);

        $this->get(str_replace('/gorsel?', '?', $url))->assertOk();
        $this->get(str_replace('w=300', 'w=301', $url))->assertNotFound();
        $this->get('/img/deneme/foto.jpg/gorsel')->assertNotFound();
    }

    #[Test]
    public function images_open_without_touching_the_database(): void
    {
        $url = ImageService::getUrl('deneme/foto.jpg', ['w' => 300]);
        DB::listen(fn ($query) => $this->fail("Görsel isteği sorgu çalıştırdı: $query->sql"));

        $response = $this->get($url)->assertOk();
        $this->assertSame([], $response->headers->getCookies());
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->get($url.'&no-cache')->assertOk();
        $this->get(ImageService::getUrl('deneme/yok.jpg', ['w' => 300]))->assertNotFound();
    }
}
