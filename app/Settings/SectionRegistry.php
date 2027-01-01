<?php

namespace App\Settings;

use App\Enums\PanelArea;
use App\Settings\Sections\Accessibility;
use App\Settings\Sections\Announcement;
use App\Settings\Sections\ApiAccess;
use App\Settings\Sections\Appearance;
use App\Settings\Sections\Assistant;
use App\Settings\Sections\BackToTop;
use App\Settings\Sections\BackupOptions;
use App\Settings\Sections\ContentOptions;
use App\Settings\Sections\EntryOptions;
use App\Settings\Sections\General;
use App\Settings\Sections\Integrations;
use App\Settings\Sections\Mail;
use App\Settings\Sections\Menus;
use App\Settings\Sections\Permissions;
use App\Settings\Sections\Privacy;
use App\Settings\Sections\QuickContact;
use App\Settings\Sections\SeoOptions;
use App\Settings\Sections\SignIn;
use App\Settings\Sections\Webhooks;

/** Panelden yönetilen bütün ayar bölümlerinin tek listesi. */
class SectionRegistry
{
    private const SECTIONS = [
        General::class, Appearance::class, Menus::class, ContentOptions::class,
        Accessibility::class, Announcement::class, QuickContact::class, BackToTop::class,
        Privacy::class, Integrations::class, Assistant::class, ApiAccess::class, Webhooks::class, EntryOptions::class, Mail::class, SeoOptions::class, Permissions::class, SignIn::class, BackupOptions::class,
    ];

    /** @var array<string, Section>|null */
    private ?array $sections = null;

    /** @return array<string, Section> */
    public function all(): array
    {
        return $this->sections ??= collect(self::SECTIONS)->map(fn (string $class) => app($class))
            ->keyBy(fn (Section $section) => $section->key())->all();
    }

    public function find(string $key): Section
    {
        return $this->all()[$key] ?? abort(404);
    }

    /** @return array<string, Section> */
    public function area(PanelArea $area): array
    {
        return array_filter($this->all(), fn (Section $section) => $section->area() === $area);
    }
}
