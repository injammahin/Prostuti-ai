<?php

namespace Tests\Feature;

use App\Mail\DailyQuotaTransport;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;
use Tests\TestCase;

class DailyQuotaMailTest extends TestCase
{
    private function account(?string $fails = null): TransportInterface
    {
        return new class($fails) implements TransportInterface
        {
            public int $sent = 0;

            public function __construct(private ?string $fails) {}

            public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
            {
                if ($this->fails !== null) {
                    throw new TransportException($this->fails);
                }
                $this->sent++;

                return new SentMessage($message, $envelope ?? Envelope::create($message));
            }

            public function __toString(): string
            {
                return 'fake';
            }
        };
    }

    private function email(): Email
    {
        return (new Email)->from(new Address('a@example.com'))->to('b@example.com')->subject('Hi')->text('Hi');
    }

    public function test_the_second_account_takes_over_when_the_first_reaches_its_daily_limit(): void
    {
        Cache::flush();
        $first = $this->account();
        $second = $this->account();
        $transport = new DailyQuotaTransport(['smtp' => $first, 'smtp2' => $second], 3);

        foreach (range(1, 5) as $ignored) {
            $transport->send($this->email());
        }

        $this->assertSame(3, $first->sent);
        $this->assertSame(2, $second->sent);
        $this->assertSame(3, DailyQuotaTransport::sentToday('smtp'));
    }

    public function test_an_account_that_reports_its_limit_rests_but_a_bad_address_does_not_rest_it(): void
    {
        Cache::flush();
        $second = $this->account();
        $transport = new DailyQuotaTransport(['smtp' => $this->account('421 Daily sending limit exceeded'), 'smtp2' => $second], 300);
        $transport->send($this->email());
        $this->assertSame(1, $second->sent);

        Cache::flush();
        $healthy = $this->account();
        $badAddress = new DailyQuotaTransport(['smtp' => $this->account('550 Recipient address rejected'), 'smtp2' => $healthy], 300);
        $badAddress->send($this->email());
        $this->assertFalse(Cache::has('mail-quota-full:smtp:'.now('UTC')->toDateString()));
    }

    public function test_it_fails_loudly_when_every_account_is_full(): void
    {
        Cache::flush();
        $transport = new DailyQuotaTransport(['smtp' => $this->account(), 'smtp2' => $this->account()], 1);
        $transport->send($this->email());
        $transport->send($this->email());

        $this->expectException(TransportException::class);
        $transport->send($this->email());
    }

    public function test_the_brevo_mailer_uses_only_accounts_that_have_a_login(): void
    {
        config(['mail.mailers.smtp.username' => 'first', 'mail.mailers.smtp2.username' => null]);

        $this->assertSame('daily-quota(smtp)', (string) app('mail.manager')->mailer('brevo')->getSymfonyTransport());
    }
}
