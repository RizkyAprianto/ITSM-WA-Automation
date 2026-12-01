<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class TicketAssignment
{
    public function __construct(private TicketTransition $transitions) {}

    public function assign(Ticket $ticket, User $actor, string $category, int $assigneeId): void
    {
        DB::transaction(function () use ($ticket, $actor, $category, $assigneeId) {
            $current = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);
            abort_if($current->status !== 'baru', 409, 'Status tiket sudah berubah. Kembali ke detail untuk melihat penugasan terbaru.');

            $assignee = User::query()->whereKey($assigneeId)->where('role', 'petugas')
                ->where('is_active', true)->sharedLock()->first();
            if ($assignee === null) {
                throw ValidationException::withMessages(['assigned_to' => 'Pilih Petugas CISO yang masih aktif.']);
            }

            $this->transitions->record($current, $actor, 'ditugaskan', 'Tiket ditugaskan kepada '.$assignee->name.'.', [
                'category' => $category,
                'assigned_to' => $assignee->id,
                'assigned_at' => now(),
            ]);
        });
    }
}
