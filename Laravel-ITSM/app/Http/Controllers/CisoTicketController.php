<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketAssignment;
use App\Services\TicketTransition;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class CisoTicketController extends Controller
{
    public function dashboard(): View
    {
        $totals = DB::table('tickets')->selectRaw('status, count(*) AS total')
            ->groupBy('status')->pluck('total', 'status');
        $tickets = $this->tickets()->limit(5)->get();

        return view('ciso.dashboard', ['statuses' => Ticket::STATUSES, 'totals' => $totals, 'tickets' => $tickets, 'categories' => Ticket::CATEGORIES]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        $validator = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(Ticket::STATUSES))],
            'category' => ['nullable', Rule::in(array_keys(Ticket::CATEGORIES))],
            'assignee' => ['nullable', 'regex:/\A(?:none|[1-9][0-9]{0,17})\z/'],
        ], [
            'q.max' => 'Pencarian maksimal 100 karakter.',
            'status.in' => 'Pilih status yang tersedia.',
            'category.in' => 'Pilih kategori yang tersedia.',
            'assignee.regex' => 'Pilih petugas yang tersedia.',
        ]);
        if ($validator->fails()) {
            return redirect()->route('tickets.index')->withErrors($validator);
        }

        $filters = array_filter($validator->validated(), static fn ($value) => $value !== null && $value !== '');
        $query = $this->tickets();
        if (isset($filters['q'])) {
            $pattern = '%'.addcslashes($filters['q'], '\\%_').'%';
            $query->where(fn (Builder $match) => $match
                ->where('tickets.ticket_number', 'ilike', $pattern)
                ->orWhere('tickets.reported_name', 'ilike', $pattern));
        }

        foreach (['status', 'category'] as $field) {
            if (isset($filters[$field])) {
                $query->where('tickets.'.$field, $filters[$field]);
            }
        }

        if (isset($filters['assignee'])) {
            $filters['assignee'] === 'none'
                ? $query->whereNull('tickets.assigned_to')
                : $query->where('tickets.assigned_to', $filters['assignee']);
        }

        return view('ciso.tickets', [
            'tickets' => $query->paginate(15)->appends($filters),
            'filters' => $filters,
            'statuses' => Ticket::STATUSES,
            'categories' => Ticket::CATEGORIES,
            'assignees' => DB::table('users')->where('role', 'petugas')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        $ticketContext = $this->ticketContext($request);
        $fromDashboard = isset($ticketContext['from']);

        return view('ciso.ticket-detail', [
            'ticket' => $ticket,
            'statuses' => Ticket::STATUSES,
            'categories' => Ticket::CATEGORIES,
            'employeeNip' => DB::table('employees')->where('id', $ticket->employee_id)->value('nip'),
            'assigneeName' => DB::table('users')->where('id', $ticket->assigned_to)->value('name'),
            'attachments' => $ticket->attachments()->orderBy('id')->get(),
            'history' => DB::table('ticket_histories AS history')
                ->leftJoin('users AS actor', 'actor.id', '=', 'history.changed_by')
                ->select('history.old_status', 'history.new_status', 'history.note', 'history.created_at', 'actor.name AS actor_name')
                ->where('history.ticket_id', $ticket->id)
                ->orderByDesc('history.created_at')->orderByDesc('history.id')->get(),
            'eligibleAssignees' => $ticket->status === 'baru' && Gate::allows('assign', $ticket)
                ? User::query()->where('role', 'petugas')->where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect(),
            'ticketContext' => $ticketContext,
            'statusActions' => Gate::allows('transition', $ticket) ? TicketTransition::available($ticket->status) : [],
            'backUrl' => $fromDashboard ? route('dashboard') : route('tickets.index', $ticketContext),
            'backLabel' => $fromDashboard ? 'Kembali ke dashboard' : 'Kembali ke daftar tiket',
        ]);
    }

    public function assign(Request $request, Ticket $ticket, TicketAssignment $assignment): RedirectResponse
    {
        Gate::authorize('assign', $ticket);

        $data = $request->validate([
            'category' => ['required', 'string', Rule::in(array_keys(Ticket::CATEGORIES))],
            'assigned_to' => ['required', 'integer', 'min:1'],
        ], [
            'category.required' => 'Pilih kategori layanan.',
            'category.in' => 'Pilih kategori layanan yang tersedia.',
            'assigned_to.required' => 'Pilih Petugas CISO.',
            'assigned_to.integer' => 'Pilih Petugas CISO yang tersedia.',
            'assigned_to.min' => 'Pilih Petugas CISO yang tersedia.',
        ]);

        $assignment->assign($ticket, $request->user(), $data['category'], (int) $data['assigned_to']);

        return redirect()->route('tickets.show', ['ticket' => $ticket->ticket_number] + $this->ticketContext($request))
            ->with('ticket_notice', 'Tiket berhasil ditugaskan.');
    }

    public function transition(Request $request, Ticket $ticket, TicketTransition $transitions): RedirectResponse
    {
        Gate::authorize('transition', $ticket);

        $data = $request->validate([
            'action' => ['required', 'string', Rule::in(array_keys(TicketTransition::ACTIONS))],
            'solusi' => ['required_if:action,selesai', 'nullable', 'string', 'max:2000'],
            'alasan' => ['required_if:action,buka_kembali', 'nullable', 'string', 'max:2000'],
            'confirmed' => ['accepted_if:action,tutup'],
        ], [
            'action.in' => 'Pilih tindakan tiket yang tersedia.',
            'solusi.required_if' => 'Isi solusi sebelum menandai tiket selesai.',
            'solusi.max' => 'Solusi maksimal 2.000 karakter.',
            'alasan.required_if' => 'Isi alasan sebelum membuka kembali tiket.',
            'alasan.max' => 'Alasan maksimal 2.000 karakter.',
            'confirmed.accepted_if' => 'Konfirmasi penutupan tiket terlebih dahulu.',
        ]);

        $transitions->change($ticket, $request->user(), $data['action'], $data['solusi'] ?? null, $data['alasan'] ?? null);

        return redirect()->route('tickets.show', ['ticket' => $ticket->ticket_number] + $this->ticketContext($request))
            ->with('ticket_notice', 'Status tiket berhasil diperbarui.');
    }

    private function ticketContext(Request $request): array
    {
        if ($request->query('from') === 'dashboard') {
            return ['from' => 'dashboard'];
        }

        return array_filter(
            Arr::only($request->query(), ['q', 'status', 'category', 'assignee', 'page']),
            static fn ($value) => is_string($value) && $value !== '',
        );
    }

    private function tickets(): Builder
    {
        return DB::table('tickets')
            ->leftJoin('users AS assignee', 'assignee.id', '=', 'tickets.assigned_to')
            ->select('tickets.ticket_number', 'tickets.reported_name', 'tickets.reported_unit',
                'tickets.category', 'tickets.status', 'tickets.created_at', 'assignee.name AS assignee_name')
            ->orderByDesc('tickets.created_at')->orderByDesc('tickets.id');
    }
}
