<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Models\Concerns\HasTranslations;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class HomepageSection extends Model
{
    use BelongsToSchool, HasTranslations;

    /** Section keys in homepage order. */
    public const KEYS = [
        'welcome', 'statistics', 'programs', 'why_choose', 'facilities', 'achievements',
        'news_notices', 'events', 'gallery', 'testimonials', 'admission_cta', 'contact',
    ];

    /** @var list<string> */
    protected array $translatableHtml = ['content'];

    protected $fillable = ['key', 'title', 'subtitle', 'content', 'image', 'data', 'is_active'];

    protected function casts(): array
    {
        return ['content' => CleanHtml::class, 'data' => 'array', 'is_active' => 'boolean'];
    }
}
