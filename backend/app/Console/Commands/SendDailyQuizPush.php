<?php

namespace App\Console\Commands;

use App\Jobs\SendPushMessage;
use App\Models\PushMessage;
use Illuminate\Console\Command;

class SendDailyQuizPush extends Command
{
    protected $signature = 'push:daily-quiz';

    protected $description = "Remind browsers that follow the daily quiz that today's quiz is ready";

    public function handle(): int
    {
        $message = PushMessage::query()->create([
            'title' => 'আজকের কুইজ তৈরি 📝',
            'body' => '১০টি প্রশ্ন, ৫ মিনিট — আজকের ফ্রি কুইজ দিয়ে প্রস্তুতি যাচাই করুন।',
            'url' => '/daily',
            'topics' => ['daily'],
            'automatic' => true,
            'source_type' => 'daily',
        ]);

        SendPushMessage::dispatchSync($message->id);
        $this->info("Sent to {$message->refresh()->sent} browser(s).");

        return self::SUCCESS;
    }
}
