<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use IntlDateFormatter;

/**
 * Dates in the three calendars used in Bangladesh: Gregorian, Bangla (the revised calendar of Bangla Academy, 2019)
 * and Hijri.
 */
class Calendars
{
    public const WEEKDAYS = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

    public const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

    public const BANGLA_MONTHS = ['বৈশাখ', 'জ্যৈষ্ঠ', 'আষাঢ়', 'শ্রাবণ', 'ভাদ্র', 'আশ্বিন', 'কার্তিক', 'অগ্রহায়ণ', 'পৌষ', 'মাঘ', 'ফাল্গুন', 'চৈত্র'];

    /** Two Bangla months to each season, from Boishakh. */
    public const SEASONS = ['গ্রীষ্ম', 'বর্ষা', 'শরৎ', 'হেমন্ত', 'শীত', 'বসন্ত'];

    public const HIJRI_MONTHS = ['মহররম', 'সফর', 'রবিউল আউয়াল', 'রবিউস সানি', 'জমাদিউল আউয়াল', 'জমাদিউস সানি', 'রজব', 'শাবান', 'রমজান', 'শাওয়াল', 'জিলকদ', 'জিলহজ'];

    public const HIJRI_MONTHS_AR = ['مُحَرَّم', 'صَفَر', 'رَبِيع الأَوَّل', 'رَبِيع الآخِر', 'جُمَادَى الأُولَى', 'جُمَادَى الآخِرَة', 'رَجَب', 'شَعْبَان', 'رَمَضَان', 'شَوَّال', 'ذُو القَعْدَة', 'ذُو الحِجَّة'];

    /**
     * The revised Bangla calendar: the year starts on 14 April; Boishakh to Ashwin have 31 days, Falgun 29 (30 in a
     * Gregorian leap year) and the others 30.
     *
     * @return array{day: int, month: int, year: int, season: string, text: string}
     */
    public static function bangla(CarbonInterface $date): array
    {
        $date = Carbon::parse($date->toDateString());
        $start = Carbon::create($date->year, 4, 14);

        if ($date->lt($start)) {
            $start = Carbon::create($date->year - 1, 4, 14);
        }

        $lengths = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, Carbon::create($start->year + 1)->isLeapYear() ? 30 : 29, 30];
        $day = (int) $start->diffInDays($date);
        $month = 0;

        while ($day >= $lengths[$month]) {
            $day -= $lengths[$month++];
        }

        $year = $start->year - 593;

        return [
            'day' => $day + 1,
            'month' => $month,
            'year' => $year,
            'season' => self::SEASONS[intdiv($month, 2)],
            'text' => Bangla::digits($day + 1).' '.self::BANGLA_MONTHS[$month].' '.Bangla::digits($year),
        ];
    }

    /**
     * The Hijri date as observed in Bangladesh: Umm al-Qura moved by the usual local offset (the moon is usually seen
     * here a day after Saudi Arabia), so it may differ by a day.
     *
     * @return array{day: int, month: int, year: int, text: string, arabic: string}|null
     */
    public static function hijri(CarbonInterface $date): ?array
    {
        if (! class_exists(IntlDateFormatter::class)) {
            return null;
        }

        $moved = Carbon::parse($date->toDateString(), 'UTC')->addDays((int) config('holidays.hijri_offset', -1))->setTime(12, 0);
        $formatter = new IntlDateFormatter('en@calendar=islamic-umalqura', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', IntlDateFormatter::TRADITIONAL, 'd|M|y');
        $parts = explode('|', (string) $formatter->format($moved));

        if (count($parts) !== 3) {
            return null;
        }

        [$day, $month, $year] = array_map('intval', $parts);
        $arabic = new IntlDateFormatter('ar@calendar=islamic-umalqura;numbers=arab', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'UTC', IntlDateFormatter::TRADITIONAL, 'd MMMM y');

        return [
            'day' => $day,
            'month' => $month - 1,
            'year' => $year,
            'text' => Bangla::digits($day).' '.self::HIJRI_MONTHS[$month - 1].' '.Bangla::digits($year).' হিজরি',
            'arabic' => $arabic->format($moved).' هـ',
        ];
    }

    /**
     * "সোমবার, ৮ ডিসেম্বর ২০২৬".
     */
    public static function gregorian(CarbonInterface $date): string
    {
        return self::WEEKDAYS[$date->dayOfWeek].', '.Bangla::digits($date->day).' '.self::MONTHS[$date->month - 1].' '.Bangla::digits($date->year);
    }

    /**
     * Today in Bangladesh.
     */
    public static function today(): Carbon
    {
        return now(config('app.student_timezone') ?: 'Asia/Dhaka')->startOfDay();
    }
}
