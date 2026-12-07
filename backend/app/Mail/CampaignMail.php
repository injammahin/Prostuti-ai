<?php

namespace App\Mail;

use App\Models\EmailCampaign;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * One student's copy of an admin email campaign, with their name filled in and a one-click unsubscribe link.
 */
class CampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public EmailCampaign $campaign, public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: EmailCampaign::personalize($this->campaign->subject, $this->user),
        );
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.campaign',
            with: [
                'heading' => EmailCampaign::personalize($this->campaign->heading, $this->user),
                'paragraphs' => preg_split('/\R{2,}/', trim(EmailCampaign::personalize($this->campaign->body, $this->user))),
                'buttonText' => $this->campaign->button_text,
                'buttonUrl' => $this->campaign->buttonLink(),
                'unsubscribeUrl' => $this->unsubscribeUrl(),
            ],
        );
    }

    private function unsubscribeUrl(): string
    {
        return URL::signedRoute('email.unsubscribe', ['user' => $this->user->id]);
    }
}
