<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class TicketTransition
{
    public const ACTIONS = [
        'mulai' => ['ditugaskan', 'diproses'],
        'selesai' => ['diproses', 'selesai'],
        'buka_kembali' => ['selesai', 'diproses'],
        'tutup' => ['selesai', 'ditutup'],
    ];

    public static function available(string $status): array
    {
        return array_keys(array_filter(self::ACTIONS, static fn ($action) => $action[0] === $status));
    }

    public function change(Ticket $ticket, User $actor, string $action, ?string $solution, ?string $reason): void
    {
        DB::transaction(function () use ($ticket, $actor, $action, $solution, $reason) {
            $current = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            Gate::forUser($actor)->authorize('transition', $current);

            [$from, $to] = self::ACTIONS[$action];
            abort_unless($current->status === $from, 409, 'Status tiket sudah berubah atau tindakan tidak sesuai. Buka kembali detail untuk melihat status terakhir.');

            $now = now();
            [$note, $fields] = match ($action) {
                'mulai' => ['Penanganan tiket dimulai.', $current->first_response_at === null ? ['first_response_at' => $now] : []],
                'selesai' => ['Solusi: '.$solution, ['solusi' => $solution, 'resolved_at' => $now]],
                'buka_kembali' => ['Alasan pembukaan kembali: '.$reason, ['solusi' => null, 'resolved_at' => null]],
                'tutup' => ['Penyelesaian dikonfirmasi dan tiket ditutup.', ['closed_at' => $now]],
            };

            $this->record($current, $actor, $to, $note, $fields);
        });
    }

    /** Persist a status change after the caller locks the ticket inside a transaction. */
    public function record(Ticket $ticket, User $actor, string $status, string $note, array $fields): void
    {
        $now = now();
        DB::table('tickets')->where('id', $ticket->id)->update([
            'status' => $status,
            'updated_at' => $now,
        ] + $fields);

        $history = DB::table('ticket_histories')->insertGetId([
            'ticket_id' => $ticket->id,
            'changed_by' => $actor->id,
            'old_status' => $ticket->status,
            'new_status' => $status,
            'note' => $note,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $label = Ticket::STATUSES[$status];
        DB::table('notification_logs')->insert([
            'ticket_id' => $ticket->id,
            'ticket_history_id' => $history,
            'employee_id' => $ticket->employee_id,
            'destination_chat_id' => $ticket->source_chat_id,
            'type' => 'status',
            'message' => "Tiket {$ticket->ticket_number} diperbarui. Status: {$label}.",
            'status' => 'pending',
            'queued_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
