<?php

namespace App\Models;

use App\Services\PageShell;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Website settings the admin can change without code (announcement bar, daily goal…).
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * Default values for every known setting.
     *
     * @var array<string, mixed>
     */
    public const DEFAULTS = [
        'announcement_enabled' => false,
        'announcement_text' => '',
        'announcement_link' => '',
        'announcement_tone' => 'info',
        'daily_goal' => 20,
        'daily_quiz_size' => 10,
        // The "rate bd3schools" popup: shown after 3 minutes while on; a new round asks again those who answered before.
        'review_prompt_enabled' => false,
        'review_prompt_round' => 1,
    ];

    private const CACHE_KEY = 'site-settings';

    /**
     * All settings merged over their defaults.
     *
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => array_merge(
            self::DEFAULTS,
            static::query()->pluck('value', 'key')->all(),
        ));
    }

    public static function get(string $key): mixed
    {
        return self::values()[$key] ?? null;
    }

    /**
     * The message above every public page, while the admin has it on.
     *
     * @return array{text: string, link: ?string, tone: string}|null
     */
    public static function announcement(): ?array
    {
        $settings = self::values();

        return $settings['announcement_enabled'] && filled($settings['announcement_text']) ? [
            'text' => $settings['announcement_text'],
            'link' => $settings['announcement_link'] ?: null,
            'tone' => $settings['announcement_tone'],
        ] : null;
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS)) {
                static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }

        Cache::forget(self::CACHE_KEY);
        PageShell::refresh(); // the announcement is part of every public page
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
