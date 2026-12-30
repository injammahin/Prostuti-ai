<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * An email the admin sent to chosen students from the Students list: its text, button and how many went out.
 * Earlier campaigns double as templates for the next one.
 */
#[Fillable(['subject', 'heading', 'body', 'button_text', 'button_url', 'recipients', 'sent', 'failed', 'skipped', 'sent_by', 'finished_at'])]
class EmailCampaign extends Model
{
    /**
     * Ready-made starting points; every field can be changed before sending. {name} becomes the student's first name.
     *
     * @var array<string, array{label: string, subject: string, heading: string, body: string, button_text: string, button_url: string}>
     */
    public const PRESETS = [
        'pro-52-bcs' => [
            'label' => '52nd BCS Pro (৳99, until the exam ends)',
            'subject' => '{name}, ৫২তম বিশেষ বিসিএসের পুরো প্রস্তুতি একবারই ৳৯৯-এ',
            'heading' => 'আবেদন শেষ ৩১ জানুয়ারি, এমসিকিউ সম্ভাব্য মার্চে: প্রস্তুতি এখনই',
            'body' => "৫২তম বিশেষ বিসিএসে প্রশাসন ও পুলিশে ৭০০ পদ। পরীক্ষা ৩০০ নম্বরের: এমসিকিউ ১৫০, বুদ্ধিমত্তা ৫০ ও ভাইভা ১০০। হাতে সময় মাত্র কয়েক সপ্তাহ, তাই কী পড়বেন আর কী বাদ দেবেন, সেটাই আসল।\n\nPro-তে যা যা পাবেন:\n✓ ৫২তম বিসিএস টার্গেট: সব বিষয়ের প্রতিটি টপিকের পূর্ণ নোট, গুরুত্ব অনুযায়ী তারকা চিহ্নসহ\n✓ টপিক ধরে বিগত বিসিএসের প্রশ্ন: কোন প্রশ্ন কোন বিসিএসে এসেছে, বারবার আসা প্রশ্ন আলাদা করে\n✓ নতুন বুদ্ধিমত্তা পরীক্ষা (৫০ নম্বর): ১০ টপিকে শর্টকাট নোট ও ৪০০ অনুশীলনী প্রশ্ন, ধাপে ধাপে সমাধান\n✓ ১০টি Pro স্পেশাল মডেল টেস্ট, প্রতিটিতে ২০০ প্রশ্ন\n✓ বিষয়ভিত্তিক পূর্ণ পরীক্ষা: টাইমার ও নেগেটিভ মার্কিংসহ, শেষে ফলাফল\n✓ প্রতিটি প্রশ্নের ব্যাখ্যা: সঠিক উত্তর কেন সঠিক, অন্যগুলো কেন ভুল\n✓ নোট ও প্র্যাকটিস PDF আকারে ডাউনলোড\n\nখরচ একবারই ৳৯৯ (লঞ্চ অফার ৩১ জানুয়ারি পর্যন্ত, এরপর ৳১৪৯), পুরো ৫২তম বিসিএস শেষ পর্যন্ত। মাসিক কোনো চার্জ বা অটো-রিনিউ নেই। bKash-এ পেমেন্ট করে TrxID দিলে সাধারণত ৫ মিনিটের মধ্যে Pro চালু হয়।\n\nআগে দেখে নিতে চান? প্রতিটি বিষয়ের প্রথম টপিক সবার জন্য ফ্রি।",
            'button_text' => 'Pro দেখুন — ৳৯৯ →',
            'button_url' => '/app/pro',
        ],
        'intelligence-test' => [
            'label' => 'New: intelligence test practice (50 marks)',
            'subject' => 'নতুন: ৫২তম বিশেষ বিসিএসের বুদ্ধিমত্তা পরীক্ষার ৪০০ প্রশ্ন, প্রথম টপিক ফ্রি',
            'heading' => '{name}, বুদ্ধিমত্তার ৫০ নম্বরে পাস ২৫: প্রস্তুতি শুরু করুন',
            'body' => "৫২তম বিশেষ বিসিএসে এবার ৫০ নম্বরের আলাদা বুদ্ধিমত্তা পরীক্ষা, পাস নম্বর ২৫। পিএসসি এখনো বিস্তারিত ধরন জানায়নি, তাই আমরা বিগত বিসিএসের মানসিক দক্ষতার প্রশ্ন বিশ্লেষণ করে ১০টি টপিক সাজিয়েছি।\n\nপ্রতিটি টপিকে যা আছে:\n✓ শর্টকাট নোট: নিয়ম, ফাঁদ আর দ্রুত সমাধানের কৌশল, উদাহরণসহ\n✓ বিগত বিসিএসের মানসিক দক্ষতার প্রশ্ন, কোনটি কোন বিসিএসে এসেছে\n✓ ৪০টি নতুন অনুশীলনী প্রশ্ন, প্রতিটির ধাপে ধাপে সমাধান\n✓ টাইমারসহ প্র্যাকটিস, শেষে ঠিক-ভুলের হিসাব\n\nটপিকগুলো: সিরিজ, সাদৃশ্য, বেমানান, কোডিং, রক্তের সম্পর্ক, দিক, সারি ও আসন, বার-ঘড়ি, সিলোজিজম ও ধাঁধা।\n\n\"সংখ্যা ও বর্ণ সিরিজ\" টপিকটি সবার জন্য ফ্রি। বাকি ৯টি টপিক Pro-তে, একবারই ৳৯৯ (লঞ্চ অফার ৩১ জানুয়ারি পর্যন্ত, এরপর ৳১৪৯), পুরো ৫২তম বিসিএস শেষ পর্যন্ত।",
            'button_text' => 'ফ্রি টপিক শুরু করুন →',
            'button_url' => '/app/bcs-target/intelligence/series',
        ],
        'live-exam-weekly' => [
            'label' => 'Free weekly live model test (Friday 8 pm)',
            'subject' => 'ফ্রি সাপ্তাহিক লাইভ মডেল টেস্ট: শুক্রবার রাত ৮টা',
            'heading' => '{name}, এই শুক্রবার রাত ৮টায় সবার সঙ্গে একই সময়ে পরীক্ষা দিন',
            'body' => "৫২তম বিশেষ বিসিএসের প্রিলির মতো করে প্রতি শুক্রবার রাত ৮টায় হবে লাইভ মডেল টেস্ট। সবাই একই সময়ে, একই প্রশ্নে পরীক্ষা দেবেন, তাই নিজের অবস্থান বোঝার এটাই সবচেয়ে ভালো উপায়।\n\nপরীক্ষার ধরন:\n✓ ১৫০টি এমসিকিউ: বাংলা, ইংরেজি, বাংলাদেশ বিষয়াবলি, আন্তর্জাতিক বিষয়াবলি ও গাণিতিক যুক্তি, প্রতিটি ৩০\n✓ সময় ১ ঘণ্টা ৩০ মিনিট, রাত ৮টা থেকে ৯টা ৩০ মিনিট\n✓ প্রতিটি ভুল উত্তরে ০.৫ নম্বর কাটা যাবে, আসল পরীক্ষার মতো\n✓ যেকোনো বিষয় দিয়ে শুরু করতে পারবেন, পরে অন্য বিষয়ে যাবেন\n✓ পরীক্ষা শেষেই ফল ও মেধাক্রম, এরপর সমাধান\n\nরেজিস্টার্ড সবার জন্য একদম ফ্রি। আগে থেকে রেজিস্টার করে রাখুন, রাত ৮টায় পরীক্ষা নিজে থেকেই শুরু হবে।",
            'button_text' => 'লাইভ টেস্টে রেজিস্টার করুন →',
            'button_url' => '/live-exams',
        ],
        'current-affairs' => [
            'label' => 'This week\'s current affairs',
            'subject' => 'এই সপ্তাহের সাম্প্রতিক বিষয়াবলি এসে গেছে 📰',
            'heading' => '{name}, এই সপ্তাহের সাম্প্রতিক বিষয়াবলি পড়েছেন?',
            'body' => "বিসিএস, ব্যাংক ও প্রাইমারি পরীক্ষায় সাম্প্রতিক বিষয়াবলি থেকে প্রতিবার প্রশ্ন আসে।\n\nএই সপ্তাহের জাতীয় ও আন্তর্জাতিক গুরুত্বপূর্ণ প্রশ্নোত্তর ব্যাখ্যাসহ সাজিয়ে রেখেছি। মাত্র ১০ মিনিটে পড়ে ফেলুন।",
            'button_text' => 'সাম্প্রতিক বিষয়াবলি পড়ুন →',
            'button_url' => '/current-affairs',
        ],
        'come-back' => [
            'label' => 'We miss you: come back and practise',
            'subject' => '{name}, আপনার প্রস্তুতি কেমন চলছে?',
            'heading' => 'আজ মাত্র ১০টি প্রশ্ন দিয়ে আবার শুরু করুন',
            'body' => "অনেক দিন আপনাকে দেখিনি। প্রতিদিন অল্প অল্প অনুশীলনই পরীক্ষায় সবচেয়ে বেশি কাজে আসে।\n\nআজকের ফ্রি কুইজে ১০টি প্রশ্ন, সময় লাগবে ৫ মিনিট।",
            'button_text' => 'আজকের কুইজ দিন →',
            'button_url' => '/daily',
        ],
        'new-notices' => [
            'label' => 'New job circulars',
            'subject' => 'নতুন সরকারি চাকরির বিজ্ঞপ্তি প্রকাশিত হয়েছে',
            'heading' => 'এই সপ্তাহের নতুন চাকরির বিজ্ঞপ্তি',
            'body' => 'এই সপ্তাহে বেশ কয়েকটি নতুন সরকারি চাকরির বিজ্ঞপ্তি প্রকাশিত হয়েছে। আবেদনের শেষ তারিখ, যোগ্যতা ও আবেদন লিংক এক জায়গায় দেখুন।',
            'button_text' => 'বিজ্ঞপ্তিগুলো দেখুন →',
            'button_url' => '/notices',
        ],
        'model-test' => [
            'label' => 'Take a model test',
            'subject' => 'নিজেকে যাচাই করুন: ফ্রি মডেল টেস্ট',
            'heading' => '{name}, আজ একটি মডেল টেস্ট দিয়ে দেখুন',
            'body' => 'আসল পরীক্ষার মতো সময় ও নেগেটিভ মার্কিংসহ মডেল টেস্ট দিন, আর দেখুন কোন বিষয়ে আরও পড়া দরকার।',
            'button_text' => 'মডেল টেস্ট শুরু করুন →',
            'button_url' => '/app/model-test',
        ],
    ];

    /** Puts the student's first name in place of {name}. */
    public static function personalize(string $text, User|Subscriber $user): string
    {
        $first = Str::before(trim((string) $user->name), ' ') ?: 'শিক্ষার্থী';

        return str_replace('{name}', $first, $text);
    }

    /** A site path ("/current-affairs") becomes a full link to the website; full links stay as they are. */
    public function buttonLink(): ?string
    {
        if (blank($this->button_url)) {
            return null;
        }

        return Str::startsWith($this->button_url, ['http://', 'https://'])
            ? $this->button_url
            : rtrim((string) config('app.frontend_url'), '/').'/'.ltrim($this->button_url, '/');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    protected function casts(): array
    {
        return [
            'finished_at' => 'datetime',
        ];
    }
}
