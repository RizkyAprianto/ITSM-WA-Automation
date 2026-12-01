<div class="table-scroll" tabindex="0" role="region" aria-label="Tabel daftar tiket">
    <table>
        <thead>
            <tr>
                <th scope="col">Nomor tiket</th>
                <th scope="col">Pelapor</th>
                <th scope="col">Divisi / Cabang</th>
                <th scope="col">Kategori</th>
                <th scope="col">Status</th>
                <th scope="col">Petugas</th>
                <th scope="col">Masuk (WIB)</th>
            </tr>
        </thead>
        <tbody>
        @foreach($tickets as $ticket)
            <tr>
                <th scope="row" class="ticket-number">
                    <a href="{{ route('tickets.show', ['ticket' => $ticket->ticket_number] + $ticketContext) }}">{{ $ticket->ticket_number }}</a>
                </th>
                <td>{{ $ticket->reported_name }}</td>
                <td>{{ $ticket->reported_unit }}</td>
                <td>{{ $categories[$ticket->category] ?? 'Belum diklasifikasi' }}</td>
                <td><span class="status status-{{ $ticket->status }}">{{ $statuses[$ticket->status] }}</span></td>
                <td>{{ $ticket->assignee_name ?? 'Belum ditugaskan' }}</td>
                <td>@include('ciso.time', ['value' => $ticket->created_at])</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
