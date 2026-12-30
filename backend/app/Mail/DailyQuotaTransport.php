<?php

namespace App\Mail;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;
use Throwable;

/**
 * Several free mail accounts used one after another: each sends until its daily limit (counted per UTC day, as Brevo
 * resets), then the next takes over. A message an account refuses is tried on the next one; when the refusal is about
 * the account (limit reached early, a bad key) that account rests for the rest of the day. So every email of the site
 * (campaigns included) keeps going while any account has room.
 */
class DailyQuotaTransport implements TransportInterface
{
    /**
     * @param  array<string, TransportInterface>  $transports  mailer name => transport, in the order to use them
     */
    public function __construct(private array $transports, private int $dailyLimit) {}

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        $lastError = null;

        foreach ($this->transports as $name => $transport) {
            if (self::sentToday($name) >= $this->dailyLimit || Cache::has(self::fullKey($name))) {
                continue;
            }

            try {
                $sent = $transport->send($message, $envelope);
                Cache::add(self::countKey($name), 0, now()->addDays(2));
                Cache::increment(self::countKey($name));

                return $sent;
            } catch (Throwable $e) {
                $lastError = $e;
                // Only a limit or login error rests the account for the day; one bad address must not.
                if (self::isAccountProblem($e)) {
                    Cache::put(self::fullKey($name), true, now('UTC')->endOfDay());
                }
                Log::warning("Mail account {$name} refused a message; trying the next one.", ['error' => $e->getMessage()]);
            }
        }

        throw new TransportException('Every mail account has reached its daily limit or refused the message.', 0, $lastError);
    }

    private static function isAccountProblem(Throwable $e): bool
    {
        return (bool) preg_match('/limit|quota|exceed|too many|suspend|blocked|auth|credential|535|421|454/i', $e->getMessage());
    }

    /** How many emails an account sent today (UTC day). */
    public static function sentToday(string $name): int
    {
        return (int) Cache::get(self::countKey($name), 0);
    }

    private static function countKey(string $name): string
    {
        return 'mail-quota:'.$name.':'.now('UTC')->toDateString();
    }

    private static function fullKey(string $name): string
    {
        return 'mail-quota-full:'.$name.':'.now('UTC')->toDateString();
    }

    public function __toString(): string
    {
        return 'daily-quota('.implode(', ', array_keys($this->transports)).')';
    }
}
