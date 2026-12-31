<?php

namespace App\Models;

use Database\Factories\ProEventFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing a visitor did around Pro, for the admin's "Pro activity" log.
 */
class ProEvent extends Model
{
    /** @use HasFactory<ProEventFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /**
     * Readable names for the admin panel. Unknown events are still saved and shown by their name.
     *
     * @var array<string, string>
     */
    public const LABELS = [
        'popup_shown' => 'Saw the Pro popup',
        'popup_click' => 'Clicked "See Pro" in the popup',
        'popup_close' => 'Closed the Pro popup',
        'pro_page_view' => 'Opened the Pro page',
        'pro_copy_number' => 'Copied the bKash number',
        'pro_qr_download' => 'Downloaded the QR code',
        'pro_paste' => 'Pasted a TrxID',
        'pro_submit' => 'Sent a TrxID',
        'pro_submit_error' => 'TrxID was refused',
        'topic_end_view' => 'Finished a free topic, saw the Pro offer',
        'topic_end_click' => 'Clicked "Get Pro" after a free topic',
        'pro_login_needed' => 'Visitor entered a TrxID, asked to log in',
        'pro_login_done' => 'Logged in, TrxID sent',
        'pro_whatsapp_click' => 'Clicked WhatsApp on the Pro page',
        'pro_video_play' => 'Played the payment video',
        'locked_view' => 'Saw a locked Pro page',
        'locked_click' => 'Clicked "Get Pro" on a locked page',
        'model_test_pro_click' => 'Clicked a Pro model test',
        'blog_pro_click' => 'Clicked Pro in a blog post',
        'nudge_view' => 'Saw a Pro banner',
        'nudge_click' => 'Clicked a Pro banner',
        'nudge_close' => 'Closed a Pro banner',
        'nudge_free_click' => 'Clicked "read free first" on a Pro card',
        'ai_pro_click' => 'Clicked a Pro AI button',
        'plan_view' => 'Opened the daily study plan',
        'plan_locked_click' => 'Clicked Pro on a locked study plan day',
        'weak_report_view' => 'Saw the weak-topic report',
        'weak_report_click' => 'Clicked in the weak-topic report',
        'repeated_view' => 'Saw the locked repeated-questions list',
        'repeated_click' => 'Clicked "Get Pro" in the repeated-questions list',
        'live_solutions_view' => 'Saw the live exam solutions (or their Pro lock)',
        'live_solutions_click' => 'Clicked "Get Pro" on the live exam solutions',
        'pdf_locked_view' => 'Wanted a BCS question PDF (Pro)',
        'pdf_locked_click' => 'Clicked "Get Pro" for a BCS question PDF',
        'pdf_download' => 'Downloaded a BCS question PDF',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        return self::LABELS[$this->event] ?? str_replace('_', ' ', $this->event);
    }
}
