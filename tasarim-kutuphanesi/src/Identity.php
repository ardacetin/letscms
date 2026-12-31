<?php

namespace Katalog;

use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Models\SiteSetting;
use App\Site\Site;

/**
 * Önizlemenin giydiği kimlik: iki kurmaca marka veya bu kurulumun kendi teması.
 * Seçimler site.json ile aynı biçimdedir ve aynı SiteDesign denetiminden geçer.
 */
final readonly class Identity
{
    public const CURRENT_SITE = 'site';

    private const FICTIONAL = ['dalgakiran', 'korfez-gunlugu'];

    private function __construct(
        public string $key,
        public string $name,
        public string $description,
        public array $texts,
        public array $design,
        public array $services,
        public array $categories,
    ) {}

    /** @return array<string, self> */
    public static function all(): array
    {
        $shared = self::read('ortak');
        $identities = [];

        foreach (self::FICTIONAL as $key) {
            $file = self::read($key);
            $identities[$key] = new self($key, $file['name'], $file['description'], $file['texts'], $file['design'], $shared['services'], $shared['categories']);
        }

        $site = app(Site::class);

        $identities[self::CURRENT_SITE] = new self(
            self::CURRENT_SITE,
            'Bu kurulum ('.$site->key().')',
            'SITE_KEY ile seçili sitenin gerçek teması, siteye özel görünümleri ve hizmetleri.',
            ['tagline' => 'Sitenin temasıyla örnek içerik'],
            $site->section('design'),
            $site->section('services'),
            $site->section('categories'),
        );

        return $identities;
    }

    public static function find(?string $key): self
    {
        return self::all()[$key ?? self::FICTIONAL[0]] ?? abort(404);
    }

    public function isCurrentSite(): bool
    {
        return $this->key === self::CURRENT_SITE;
    }

    public function siteName(): string
    {
        return $this->isCurrentSite() ? (string) SiteSetting::current()->name : $this->name;
    }

    /**
     * @param  array<string, string>  $chosen  aile => kimlik
     * @param  list<string>|null  $open  editöre açılacak açılış ve haber görünümleri
     */
    public function design(array $chosen = [], ?array $open = null, bool $services = true): SiteDesign
    {
        $design = $this->design;

        foreach (Family::cases() as $family) {
            $id = $chosen[$family->value] ?? null;

            if (! $family->chosenByEditor()) {
                $design[$family->value] = $id ?? $design[$family->value] ?? null;

                continue;
            }

            if ($id !== null) {
                $design[$family->value]['default'] = $id;
            }

            if ($open !== null) {
                $design[$family->value]['allowed'] = array_values(array_filter(
                    $open,
                    fn (string $item) => app(DesignRegistry::class)->find($family, $item) !== null,
                ));
            }
        }

        return new SiteDesign(app(DesignRegistry::class), array_filter($design), $services ? $this->services : [], $this->categories);
    }

    private static function read(string $file): array
    {
        return json_decode(file_get_contents(dirname(__DIR__)."/kimlikler/$file.json"), true, flags: JSON_THROW_ON_ERROR);
    }
}
