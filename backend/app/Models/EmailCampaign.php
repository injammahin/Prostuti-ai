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
