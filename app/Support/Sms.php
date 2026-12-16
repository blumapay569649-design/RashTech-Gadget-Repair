<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

class Sms
{
    /** @var callable|null */
    public static $fake = null;

    public static function fake(callable $callback): void
    {
        self::$fake = $callback;
    }

    public static function resetFake(): void
    {
        self::$fake = null;
    }

    /**
     * Send an SMS. Returns true on success, false when unconfigured or failed.
     * Wired to Semaphore (Philippines) by default.
     */
    public static function send(?string $to, string $message): bool
    {
        $to = preg_replace('/\D/', '', (string) $to);
        if ($to === '' || ! config('services.sms.enabled', false)) {
            return false;
        }

        if (is_callable(self::$fake)) {
            return (bool) (self::$fake)($to, $message);
        }

        $key = (string) config('services.sms.key');
        if ($key === '') {
            return false;
        }

        $sender = (string) config('services.sms.sender', 'RashTech');
        $endpoint = 'https://api.semaphore.co/api/v4/messages';

        try {
            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_POSTFIELDS => http_build_query([
                    'apikey' => $key,
                    'number' => $to,
                    'message' => $message,
                    'sendername' => $sender,
                ]),
            ]);
            $resp = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code < 200 || $code >= 300) {
                return false;
            }
            $json = json_decode((string) $resp, true);

            return is_array($json) && ! isset($json['error']);
        } catch (\Throwable $e) {
            Log::warning('SMS send failed: '.$e->getMessage());

            return false;
        }
    }
}
