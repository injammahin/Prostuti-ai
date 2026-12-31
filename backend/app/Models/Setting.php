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
        // The exam countdown on the BCS Target, topic and Pro pages ("আবেদন শেষ ... · প্রিলি আর ~N দিন").
        'exam_countdown_enabled' => true,
        'exam_name' => '৫২তম বিসিএস',
        'exam_apply_until' => '2027-01-31',
        'exam_prelim_date' => '2027-03-26',
        'exam_prelim_approx' => true,
        // The real number of Pro students is shown from this many up.
        'pro_users_min' => 10,
        // Students preparing with bd3schools: "৪০০+ শিক্ষার্থী আমাদের সাথে প্রস্তুতি নিচ্ছেন". 0 hides it.
        'students_count' => 0,
        // Live chat with the admin for Pro students: off while the admin is away.
        'support_chat_online' => true,
        ...self::SPECIAL_BCS_POPUP,
    ];

    /**
     * The popup announcing the 52nd Special BCS (also written to the database by a migration).
     *
     * @var array<string, mixed>
     */
    public const SPECIAL_BCS_POPUP = [
        'feature_popup_badge' => '',
        'feature_popup_title' => '৫২তম বিশেষ বিসিএস: প্রশাসন ও পুলিশে ৭০০ পদ',
        'feature_popup_text' => 'জনপ্রশাসন মন্ত্রণালয় পিএসসিকে বিশেষ বিসিএসের বিজ্ঞপ্তি দিতে বলেছে। পরীক্ষা হবে ৩০০ নম্বরের। কী নিশ্চিত আর কী গুঞ্জন, সব এক জায়গায়।',
        'feature_popup_points' => [
            '১৫০ নম্বরের এমসিকিউ: বাংলা, ইংরেজি, বাংলাদেশ, আন্তর্জাতিক ও গাণিতিক যুক্তি',
            '৫০ নম্বরের বুদ্ধিমত্তা পরীক্ষা ও ১০০ নম্বরের ভাইভা',
            'যোগ্যতা ও বয়স: বিদ্যমান বিসিএস বিধিমালা অনুযায়ী',
            '৯০ দিনের প্রস্তুতি পরিকল্পনা ও বিষয়ভিত্তিক টার্গেট',
        ],
        'feature_popup_button' => 'বিস্তারিত পড়ুন',
        'feature_popup_link' => '/blog/52nd-special-bcs-police-admin-update',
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
        self::putQuietly($values);
        PageShell::refresh(); // the announcement is part of every public page
    }

    /**
     * Saves settings that no public page shows, so the page cache stays as it is.
     *
     * @param  array<string, mixed>  $values
     */
    public static function putQuietly(array $values): void
    {
        foreach ($values as $key => $value) {
            if (array_key_exists($key, self::DEFAULTS)) {
                static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            }
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
