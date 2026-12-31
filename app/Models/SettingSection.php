<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Model;
use App\Settings\Section;

/** Bir ayar bölümünün yayındaki içeriği ve taslağı. Değerler App\Settings\Settings ile okunur. */
class SettingSection extends Model
{
    use HasMedias;

    protected $fillable = ['key', 'live', 'draft', 'version', 'meta'];

    protected $casts = ['live' => 'array', 'draft' => 'array', 'meta' => 'array'];

    public $mediasParams = [];

    public function usingSection(Section $section): static
    {
        foreach ($section->fields() as $name => $field) {
            if ($field->type === 'media') {
                $this->mediasParams[$name] = $field->mediaParams();
            }
        }

        return $this;
    }
}
