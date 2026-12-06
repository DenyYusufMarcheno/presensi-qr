<?php

namespace App\Services;

use App\Exceptions\TelegramDeliveryException;
use Illuminate\Support\Facades\Http;
use Throwable;

class TelegramClient
{
    // FROT-02, FROT-03, FROT-04, FROT-05
    public function sendMessage(string $chatId, string $message): void
    {
        $botToken = trim((string) config('services.telegram.bot_token', ''));

        if ($botToken === '') {
            throw new TelegramDeliveryException('Token bot Telegram belum dikonfigurasi.');
        }

        $baseUrl = rtrim((string) config('services.telegram.base_url', 'https://api.telegram.org'), '/');
        $endpoint = "{$baseUrl}/bot{$botToken}/sendMessage";

        try {
            $response = Http::timeout((int) config('services.telegram.timeout', 10))
                ->acceptJson()
                ->post($endpoint, [
                    'chat_id' => $chatId,
                    'text' => $message,
                ]);
        } catch (Throwable $exception) {
            throw new TelegramDeliveryException(
                'Gagal mengirim notifikasi Telegram: '.self::sanitizeError($exception->getMessage(), $botToken),
            );
        }

        if ($response->failed() || $response->json('ok') === false) {
            $description = $response->json('description');
            $reason = is_string($description) && trim($description) !== ''
                ? self::sanitizeError($description, $botToken)
                : "HTTP {$response->status()}";

            throw new TelegramDeliveryException("Gagal mengirim notifikasi Telegram: {$reason}");
        }
    }

    public static function sanitizeError(string $message, ?string $botToken = null): string
    {
        $sanitized = $message;
        $configuredToken = trim((string) ($botToken ?? config('services.telegram.bot_token', '')));

        if ($configuredToken !== '') {
            $sanitized = str_replace($configuredToken, '[REDACTED]', $sanitized);
        }

        $sanitized = (string) preg_replace('/bot\d+:[A-Za-z0-9_-]+/', 'bot[REDACTED]', $sanitized);
        $sanitized = (string) preg_replace('/\/bot[^\/\s]+/', '/bot[REDACTED]', $sanitized);
        $sanitized = trim($sanitized);

        return $sanitized !== '' ? $sanitized : 'Kesalahan pengiriman Telegram.';
    }
}
