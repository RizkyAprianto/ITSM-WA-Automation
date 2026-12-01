@extends('ciso.layout')
@section('title', $ticket->ticket_number)
@section('content')
    <a class="back-link" href="{{ $backUrl }}">{{ $backLabel }}</a>
    <header class="page-heading detail-heading">
        <div>
            <h1>{{ $ticket->ticket_number }}</h1>
            <p class="muted">Masuk @include('ciso.time', ['value' => $ticket->getRawOriginal('created_at')]) WIB</p>
        </div>
        <span class="status status-{{ $ticket->status }}">{{ $statuses[$ticket->status] }}</span>
    </header>

    @if(session('ticket_notice'))
        <p class="ticket-notice" role="status">{{ session('ticket_notice') }}</p>
    @endif

    <div class="ticket-detail">
        <div class="ticket-detail-primary">
            <section class="panel" aria-labelledby="request-title">
                <header class="panel-heading"><h2 id="request-title">Data pengajuan</h2></header>
                <div class="panel-body">
                    <dl class="detail-fields">
                        <div><dt>Nama pelapor</dt><dd>{{ $ticket->reported_name }}</dd></div>
                        <div><dt>NIP</dt><dd>{{ $employeeNip }}</dd></div>
                        <div><dt>Divisi / Cabang</dt><dd>{{ $ticket->reported_unit }}</dd></div>
                        <div><dt>IP Address</dt><dd>{{ $ticket->ip_address }}</dd></div>
                        <div><dt>Hostname</dt><dd>{{ $ticket->hostname }}</dd></div>
                    </dl>
                    <h3>Keperluan</h3>
                    <p class="preserve-lines">{{ $ticket->keperluan }}</p>
                </div>
            </section>
            <section class="panel" aria-labelledby="attachments-title">
                <header class="panel-heading"><h2 id="attachments-title">Lampiran</h2></header>
                @if($attachments->isEmpty())
                    <p class="empty compact">Tidak ada lampiran pada tiket ini.</p>
                @else
                    <ul class="attachment-list">
                        @foreach($attachments as $file)
                            <li>
                                <div class="attachment-name">
                                    <strong>{{ $file->file_name }}</strong>
                                    <span>{{ \Illuminate\Support\Number::fileSize($file->file_size) }}</span>
                                </div>
                                <div class="attachment-actions">
                                    @if($file->canPreview())
                                        <a class="button secondary" aria-label="Lihat {{ $file->file_name }}"
                                           href="{{ route('tickets.attachments', [$ticket->ticket_number, $file->id, 'lihat']) }}"
                                           target="_blank" rel="noopener">Lihat</a>
                                    @endif
                                    <a class="button secondary" aria-label="Unduh {{ $file->file_name }}"
                                       href="{{ route('tickets.attachments', [$ticket->ticket_number, $file->id, 'unduh']) }}">Unduh</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
            <section class="panel" aria-labelledby="solution-title">
                <header class="panel-heading"><h2 id="solution-title">Solusi</h2></header>
                <div class="panel-body">
                    @if(filled($ticket->solusi))
                        <p class="preserve-lines">{{ $ticket->solusi }}</p>
                    @else
                        <p class="muted">Solusi belum dicatat.</p>
                    @endif
                </div>
            </section>
        </div>
        <div class="ticket-detail-secondary">
            <section class="panel" aria-labelledby="assignment-title">
                <header class="panel-heading"><h2 id="assignment-title">Penanganan</h2></header>
                <div class="panel-body">
                    <dl class="detail-fields assignment-fields">
                        <div><dt>Kategori</dt><dd>{{ $categories[$ticket->category] ?? 'Belum diklasifikasi' }}</dd></div>
                        <div><dt>Petugas</dt><dd>{{ $assigneeName ?? 'Belum ditugaskan' }}</dd></div>
                    </dl>
                    @include('ciso.ticket-assignment')
                    @include('ciso.ticket-status-actions')
                </div>
            </section>
            <section class="panel" aria-labelledby="history-title">
                <header class="panel-heading"><h2 id="history-title">Riwayat</h2></header>
                @if($history->isEmpty())
                    <p class="empty compact">Belum ada riwayat.</p>
                @else
                    <ol class="history-list" aria-label="Perubahan terbaru terlebih dahulu">
                        @foreach($history as $entry)
                            <li>
                                <strong>{{ $entry->old_status ? $statuses[$entry->old_status].' → ' : '' }}{{ $statuses[$entry->new_status] }}</strong>
                                <div class="history-meta">{{ $entry->actor_name ?? 'Sistem' }} · @include('ciso.time', ['value' => $entry->created_at]) WIB</div>
                                @if(filled($entry->note))
                                    <p class="preserve-lines">{{ $entry->note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    </div>
@endsection
