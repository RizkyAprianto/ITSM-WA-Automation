<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class WhatsAppIntake
{
    public function __construct(
        private WhatsAppTemplate $template,
        private WhatsAppAttachment $attachments,
        private OpenWaClient $openWa,
    ) {}

    public function logUnauthenticated(DateTimeInterface $receivedAt): void
    {
        DB::table('webhook_logs')->insert([
            'signature_valid' => false,
            'result' => 'ditolak',
            'received_at' => $receivedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function receive(array $payload, DateTimeInterface $receivedAt): array
    {
        $message = $payload['data'] ?? null;
        abort_unless(is_array($message), 400);
        $body = is_string($message['body'] ?? null) ? $message['body'] : '';
        $chatId = $message['chatId'] ?? null;

        if (($message['fromMe'] ?? false) === true || ($message['isGroup'] ?? false) === true
            || (isset($message['kind']) && $message['kind'] !== 'individual') || ! $this->template->isRequest($body)) {
            return ['received' => true, 'result' => 'diabaikan'];
        }

        $sessionId = $payload['sessionId'] ?? null;
        $messageId = $message['id'] ?? null;
        $deliveryKey = $payload['idempotencyKey'] ?? null;
        foreach ([$sessionId, $messageId, $deliveryKey, $chatId] as $id) {
            abort_unless(is_string($id) && preg_match('/\A[^\x00-\x20\x7F]{1,255}\z/u', $id) === 1, 400);
        }
        if (! preg_match('/\A[0-9]+@(c\.us|s\.whatsapp\.net|lid)\z/i', $chatId)) {
            return ['received' => true, 'result' => 'diabaikan'];
        }

        $from = is_string($message['from'] ?? null) ? $message['from'] : '';
        $audit = [
            'source_session_id' => $sessionId,
            'message_id' => $messageId,
            'delivery_key' => $deliveryKey,
            'signature_valid' => true,
            'received_at' => $receivedAt,
        ];
        $path = null;

        try {
            return DB::transaction(function () use ($audit, $sessionId, $messageId, $deliveryKey, $chatId, $from, $message, $body, &$path) {
                $this->lock('openwa-delivery', $deliveryKey);
                $this->lock('openwa-message', json_encode([$sessionId, $messageId], JSON_THROW_ON_ERROR));

                $previous = DB::table('webhook_logs')
                    ->where('signature_valid', true)
                    ->whereNotIn('result', ['duplikat', 'gagal_sementara'])
                    ->where(function (Builder $query) use ($sessionId, $messageId, $deliveryKey) {
                        $query->where('delivery_key', $deliveryKey)
                            ->orWhere(fn (Builder $source) => $source->where('source_session_id', $sessionId)->where('message_id', $messageId));
                    })->first();
                if ($previous !== null) {
                    return $this->finish($audit, 'duplikat', $previous->ticket_id);
                }

                $phone = $this->senderPhone($sessionId, $from, $message['senderPhone'] ?? null);
                $audit['sender_number'] = $phone;
                $employee = $phone === null ? null : DB::table('employees')
                    ->where('no_wa', $phone)->where('is_active', true)->sharedLock()->first();
                if ($employee === null) {
                    return $this->reject($audit, $chatId, $from, 'tidak_terdaftar');
                }

                $fields = $this->template->parse($body);
                if ($fields === null) {
                    return $this->reject($audit, $chatId, $from, 'template_salah');
                }
                if ($fields['nip'] !== $employee->nip) {
                    return $this->reject($audit, $chatId, $from, 'nip_tidak_sesuai');
                }
                unset($fields['nip']);

                $attachment = null;
                if (isset($message['media']) || in_array($message['type'] ?? null, ['image', 'document', 'video', 'audio', 'voice', 'sticker'], true)) {
                    $attachment = is_array($message['media'] ?? null)
                        ? $this->attachments->read($message['media'], $sessionId, $chatId, $messageId)
                        : null;
                    if ($attachment === null) {
                        return $this->reject($audit, $chatId, $from, 'lampiran_tidak_valid');
                    }
                }

                $now = now();
                $date = $now->copy()->setTimezone('Asia/Jakarta')->format('Ymd');
                $this->lock('itsm-ticket-number', $date);
                $prefix = 'CISO-'.$date.'-';
                $previousNumber = DB::table('tickets')->where('ticket_number', 'like', $prefix.'%')->max('ticket_number');
                $sequence = $previousNumber === null ? 1 : (int) substr($previousNumber, strlen($prefix)) + 1;
                if ($sequence > 9999) {
                    throw new RuntimeException('Kapasitas penomoran tiket harian habis.');
                }
                $ticketNumber = $prefix.sprintf('%04d', $sequence);
                $timestamps = ['created_at' => $now, 'updated_at' => $now];

                $ticketId = DB::table('tickets')->insertGetId($fields + $timestamps + [
                    'ticket_number' => $ticketNumber,
                    'employee_id' => $employee->id,
                    'status' => 'baru',
                    'source_session_id' => $sessionId,
                    'source_message_id' => $messageId,
                    'source_chat_id' => $chatId,
                ]);
                $historyId = DB::table('ticket_histories')->insertGetId($timestamps + [
                    'ticket_id' => $ticketId,
                    'new_status' => 'baru',
                    'note' => 'Tiket diterima melalui WhatsApp.',
                ]);

                if ($attachment !== null) {
                    $path = 'tickets/'.$ticketId.'/'.Str::uuid().'.'.$attachment['extension'];
                    if (! Storage::disk('ticket_attachments')->put($path, $attachment['bytes'], 'private')) {
                        throw new RuntimeException('Lampiran privat gagal disimpan.');
                    }

                    DB::table('ticket_attachments')->insert($timestamps + [
                        'ticket_id' => $ticketId,
                        'file_name' => $attachment['name'],
                        'file_path' => $path,
                        'mime_type' => $attachment['mime'],
                        'file_size' => strlen($attachment['bytes']),
                    ]);
                }

                DB::table('notification_logs')->insert($timestamps + [
                    'ticket_id' => $ticketId,
                    'employee_id' => $employee->id,
                    'ticket_history_id' => $historyId,
                    'destination_chat_id' => $chatId,
                    'type' => 'konfirmasi',
                    'message' => "Permintaan diterima. Nomor tiket: {$ticketNumber}. Status: Baru.",
                    'status' => 'pending',
                    'queued_at' => $now,
                ]);

                return $this->finish($audit, 'diterima', $ticketId) + ['ticket_number' => $ticketNumber];
            });
        } catch (Throwable $error) {
            if ($path !== null) {
                try {
                    Storage::disk('ticket_attachments')->delete($path);
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }
            }

            throw $error;
        }
    }

    private function reject(array $audit, string $chatId, string $from, string $result): array
    {
        // Only reply in the same direct chat that sent the authenticated event.
        if ($chatId === $from) {
            $destination = $audit['sender_number'] ? $audit['sender_number'].'@c.us' : $chatId;
            $session = $audit['source_session_id'];
            $this->lock('itsm-validation-reply', $session.'|'.$destination);
            $now = now();
            $recent = DB::table('notification_logs')->where('type', 'penolakan')
                ->where('source_session_id', $session)->where('destination_chat_id', $destination)
                ->where('queued_at', '>=', $now->copy()->subMinutes(10))->exists();

            if (! $recent) {
                $message = match ($result) {
                    'template_salah' => "Format pengajuan belum lengkap. Isi setiap kolom pada baris tersendiri:\nNama:\nNIP:\nDivisi / Cabang:\nIP Address:\nHostname:\nKeperluan:",
                    'lampiran_tidak_valid' => 'Lampiran tidak dapat diproses. Kirim ulang template dengan PDF, PNG, atau JPEG yang valid, maksimal 5 MB.',
                    default => 'Pengajuan belum dapat diverifikasi. Periksa kembali nomor WhatsApp dan NIP, atau hubungi petugas CISO.',
                };

                DB::table('notification_logs')->insert([
                    'source_session_id' => $session,
                    'destination_chat_id' => $destination,
                    'type' => 'penolakan',
                    'message' => $message,
                    'queued_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        return $this->finish($audit, $result);
    }

    private function senderPhone(string $sessionId, string $from, mixed $senderPhone): ?string
    {
        if (preg_match('/\A([1-9][0-9]{6,14})@(c\.us|s\.whatsapp\.net)\z/i', $from, $parts)) {
            return $parts[1];
        }
        if (! preg_match('/\A[0-9]+@lid\z/i', $from)) {
            return null;
        }

        $phone = is_string($senderPhone) && $senderPhone !== '' ? $senderPhone : $this->openWa->resolvePhone($sessionId, $from);
        $phone = ltrim($phone ?? '', '+');

        return preg_match('/\A[1-9][0-9]{6,14}\z/', $phone) ? $phone : null;
    }

    private function lock(string $scope, string $key): void
    {
        DB::select('SELECT pg_advisory_xact_lock(hashtext(?), hashtext(?))', [$scope, $key]);
    }

    private function finish(array $audit, string $result, ?int $ticketId = null): array
    {
        DB::table('webhook_logs')->insert($audit + [
            'ticket_id' => $ticketId,
            'result' => $result,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return ['received' => true, 'result' => $result];
    }
}
