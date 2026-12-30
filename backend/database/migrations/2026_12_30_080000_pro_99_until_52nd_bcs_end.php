<?php

use App\Models\Post;
use App\Models\ProPayment;
use App\Models\User;
use App\Services\BkashPayments;
use App\Services\PageShell;
use Illuminate\Database\Migrations\Migration;

/**
 * Pro is now ৳99 once for the whole 52nd BCS. Blog Pro boxes show the new price, and every student who already
 * paid keeps Pro until the 52nd BCS ends with nothing more to pay.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private const REPLACE = [
        'Pro নিন — ৳৪৯</a>' => 'Pro নিন — ৳৯৯</a>',
        'মাত্র ৳৪৯, পুরো ৩০ দিনের জন্য; দিনে দুই টাকারও কম, এক কাপ চায়ের দামের চেয়েও কম। কোচিংয়ের একটি মডেল টেস্টের ফিতে যা যায়, তার চেয়ে কমে পুরো মাসের প্রস্তুতি।' => 'একবারই ৳৯৯, পুরো ৫২তম বিসিএস শেষ পর্যন্ত; মাসিক কোনো চার্জ বা অটো-রিনিউ নেই। কোচিংয়ের একটি মডেল টেস্টের ফির চেয়েও কমে পুরো পরীক্ষার প্রস্তুতি।',
    ];

    public function up(): void
    {
        Post::query()->where('body', 'like', '%৳৪৯%')->each(function (Post $post): void {
            $post->forceFill(['body' => strtr((string) $post->body, self::REPLACE)])->saveQuietly();
        });

        $until = BkashPayments::until();
        if ($until !== null) {
            $paid = ProPayment::query()->where('status', 'approved')->pluck('user_id')->unique();
            User::query()->whereIn('id', $paid)->each(fn (User $user) => $user->grantProUntil($until));
        }

        if (! app()->runningUnitTests()) {
            PageShell::refresh();
        }
    }

    public function down(): void {}
};
