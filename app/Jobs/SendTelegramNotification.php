<?php

namespace App\Jobs;

use App\Models\NotificationLog;
use App\Models\User;
use App\Services\TelegramClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Throwable;

class SendTelegramNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    // FROT-02, FROT-03, FROT-04, FROT-05, KA-02
    public function __construct(
        public readonly int $userId,
        public readonly ?int $attendanceId,
        public readonly string $jenis,
        public readonly string $message,
    ) {
        $this->afterCommit();
    }

    public function handle(TelegramClient $client): void
    {
        $user = User::query()->find($this->userId);
        $chatId = trim((string) ($user?->telegram_chat_id ?? ''));

        if ($chatId === '') {
            $this->recordLog('failed', 'chat ID belum tertaut');

            return;
        }

        $client->sendMessage($chatId, $this->message);

        $this->recordLog('sent', null);
    }

    public function failed(Throwable $exception): void
    {
        $this->recordLog(
            'failed',
            TelegramClient::sanitizeError($exception->getMessage()),
        );
    }

    private function recordLog(string $status, ?string $errorMessage): void
    {
        NotificationLog::query()->create([
            'user_id' => $this->userId,
            'attendance_id' => $this->attendanceId,
            'jenis' => $this->jenis,
            'status' => $status,
            'pesan_error' => $errorMessage,
            'created_at' => Carbon::now('Asia/Jakarta'),
        ]);
    }
}
