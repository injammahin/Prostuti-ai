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
        // The "what's new" popup in the portal. Each visitor sees a given title once.
        'feature_popup_enabled' => true,
        'feature_popup_badge' => 'নতুন ফিচার',
        'feature_popup_title' => '৫২তম বিসিএস টার্গেট এখন bd3schools-এ',
        'feature_popup_text' => 'প্রিলির ১০টি বিষয় টপিক ধরে সাজানো। আগে ছোট নোট পড়ুন, তারপর ওই টপিক থেকেই আসা বিগত বিসিএসের প্রশ্নে অনুশীলন করুন।',
        'feature_popup_points' => [
            '১০০টির বেশি টপিকের গোছানো নোট, ছক ও সূত্র',
            'টপিক ধরে সাজানো ৫,০০০-এর বেশি বিগত বিসিএস প্রশ্ন, উত্তরসহ',
            'গণিত ও মানসিক দক্ষতার ধাপে ধাপে সমাধান করা উদাহরণ',
            'প্রতিটি বিষয়ের প্রথম ৩টি টপিক লগইন ছাড়াই ফ্রি',
        ],
        'feature_popup_button' => 'টার্গেট দেখুন',
        'feature_popup_link' => '/app/bcs-target',
    ];

    private const CACHE_KEY = 'site-settings';

    /**
     * All settings merged over their defaults.
     *
     * @return array<string, mixed>
     */
    public static function values(): array
    {
        // Defaults are merged outside the cache, so a setting added by a new release works before the cache is renewed.
        return array_merge(self::DEFAULTS, Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => static::query()->pluck('value', 'key')->all(),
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
     * The "what's new" popup of the portal, while the admin has it on. The id follows the title, so a new
     * title is a new popup for everyone, while a small text change does not show it again.
     *
     * @return array{id: string, badge: ?string, title: string, text: ?string, points: list<string>, button: ?string, link: ?string}|null
     */
    public static function featurePopup(): ?array
    {
        $settings = self::values();
        $title = trim((string) $settings['feature_popup_title']);

        return $settings['feature_popup_enabled'] && $title !== '' ? [
            'id' => substr(md5($title), 0, 12),
            'badge' => $settings['feature_popup_badge'] ?: null,
            'title' => $title,
            'text' => $settings['feature_popup_text'] ?: null,
            'points' => array_values(array_filter((array) $settings['feature_popup_points'])),
            'button' => $settings['feature_popup_button'] ?: null,
            'link' => $settings['feature_popup_link'] ?: null,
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
