<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use stdClass;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class WhatsAppNotificationWorker
{
    private const MAX_ATTEMPTS = 4;

    public function __construct(private OpenWaClient $openWa) {}

    public function processNext(array $ticketNumbers = []): bool
    {
        $entry = $this->claim($ticketNumbers);
        if ($entry === null) {
            return false;
        }

        $owned = DB::table('notification_logs')->where('id', $entry->id)
            ->where('status', 'pending')->where('attempts', $entry->attempts);

        if ($entry->expired || ! $entry->session_id) {
            $owned->update($this->failure($entry->expired
                ? 'Jendela retry atau jumlah percobaan habis. Periksa obrolan sebelum kirim ulang.'
                : 'Sesi sumber OpenWA tidak tersedia.'));

            return true;
        }

        // Retry uses the same key even if the gateway sent the message before the worker stopped.
        $key = 'itsm-notification-'.hash('sha256', implode('|', [
            $entry->id, $entry->queued_at, $entry->session_id, $entry->destination_chat_id,
        ]));
        $start = hrtime(true);
        try {
            $response = $this->openWa->sendText($entry->session_id, $entry->destination_chat_id, $entry->message, $key);
        } catch (ConnectionException|ServiceUnavailableHttpException) {
            $owned->update($this->retry($entry, 'Koneksi atau konfigurasi OpenWA bermasalah.'));

            return true;
        }

        $messageId = $response->json('messageId');
        if ($response->created() && is_string($messageId) && $messageId !== '' && strlen($messageId) <= 255) {
            $owned->update([
                'status' => 'sent',
                'gateway_message_id' => $messageId,
                'sent_at' => now(),
                'latency_ms' => (int) ((hrtime(true) - $start) / 1_000_000),
                'next_attempt_at' => null,
                'last_error' => null,
                'updated_at' => now(),
            ]);

            return true;
        }

        $code = $response->json('code') ?? $response->json('error.code');
        $status = $response->status();
        $error = "OpenWA HTTP {$status}.";
        if ($code === 'IDEMPOTENCY_OUTCOME_UNKNOWN') {
            $owned->update($this->failure('Hasil kirim tidak pasti. Periksa obrolan sebelum kirim ulang.'));
        } elseif ($response->successful() || $status >= 500 || in_array($status, [408, 409, 429], true)) {
            $owned->update($this->retry($entry, $error));
        } else {
            $owned->update($this->failure($error));
        }

        return true;
    }

    private function claim(array $ticketNumbers): ?stdClass
    {
        return DB::transaction(function () use ($ticketNumbers) {
            $now = now();
            $entry = DB::table('notification_logs as n')
                ->leftJoin('tickets as t', 'n.ticket_id', '=', 't.id')
                ->select('n.*')
                ->selectRaw('coalesce(n.source_session_id, t.source_session_id) as session_id')
                ->whereIn('n.type', ['konfirmasi', 'penolakan'])
                ->where('n.status', 'pending')
                ->where(fn ($query) => $query->whereNull('n.next_attempt_at')->orWhere('n.next_attempt_at', '<=', $now))
                ->when($ticketNumbers !== [], fn ($query) => $query->whereIn('t.ticket_number', $ticketNumbers))
                ->orderBy('n.queued_at')
                ->orderBy('n.id')
                ->lock('for update of n skip locked')
                ->first();

            if ($entry === null) {
                return null;
            }

            // OpenWA retains idempotency keys for 24 hours. Stop retrying before expiry.
            $entry->expired = $entry->attempts >= self::MAX_ATTEMPTS
                || ($entry->first_attempt_at !== null && Carbon::parse($entry->first_attempt_at)->lte($now->copy()->subHours(23)));
            if (! $entry->expired) {
                $entry->attempts++;
                DB::table('notification_logs')->where('id', $entry->id)->update([
                    'attempts' => $entry->attempts,
                    'first_attempt_at' => $entry->first_attempt_at ?? $now,
                    'next_attempt_at' => $now->copy()->addMinutes(2),
                    'updated_at' => $now,
                ]);
            }

            return $entry;
        });
    }

    private function retry(stdClass $entry, string $error): array
    {
        if ($entry->attempts >= self::MAX_ATTEMPTS) {
            return $this->failure($error.' Batas percobaan habis.');
        }

        return [
            'last_error' => $error,
            'next_attempt_at' => now()->addSeconds(15 * 2 ** ($entry->attempts - 1)),
            'updated_at' => now(),
        ];
    }

    private function failure(string $error): array
    {
        return ['status' => 'failed', 'last_error' => $error, 'next_attempt_at' => null, 'updated_at' => now()];
    }
}
