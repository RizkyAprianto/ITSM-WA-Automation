@extends('ciso.layout')
@section('title', 'Daftar tiket')
@section('content')
    <div class="page-heading">
        <h1>Daftar tiket</h1>
        <p class="muted">Cari dan filter tiket masuk Divisi CISO.</p>
    </div>
    @if($errors->any())
        <div class="alert" role="alert">{{ $errors->first() }}</div>
    @endif
    <section class="panel" aria-labelledby="results-title">
        <form method="get" action="{{ route('tickets.index') }}" class="filters" aria-label="Filter tiket">
            <div class="field search">
                <label for="q">Cari tiket</label>
                <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" maxlength="100" placeholder="Nomor tiket atau nama pelapor">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">Semua status</option>
                    @foreach($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <select id="category" name="category">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="assignee">Petugas</label>
                <select id="assignee" name="assignee">
                    <option value="">Semua petugas</option>
                    <option value="none" @selected(($filters['assignee'] ?? '') === 'none')>Belum ditugaskan</option>
                    @foreach($assignees as $assignee)
                        <option value="{{ $assignee->id }}" @selected(($filters['assignee'] ?? '') === (string) $assignee->id)>{{ $assignee->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="button primary">Terapkan</button>
        </form>
        <header class="panel-heading results">
            <h2 id="results-title">{{ number_format($tickets->total(), 0, ',', '.') }} tiket</h2>
            @if($filters !== [])
                <a class="button secondary" href="{{ route('tickets.index') }}">Hapus filter</a>
            @endif
        </header>
        @if($tickets->isEmpty())
            <p class="empty">
                @if($tickets->total() > 0)
                    Halaman ini kosong. <a href="{{ $tickets->url(1) }}">Kembali ke halaman pertama</a>.
                @elseif($filters !== [])
                    Tidak ada tiket yang cocok dengan filter ini.
                @else
                    Belum ada tiket yang masuk.
                @endif
            </p>
        @else
            @include('ciso.ticket-table', ['ticketContext' => $filters + ($tickets->currentPage() > 1 ? ['page' => $tickets->currentPage()] : [])])
            @if($tickets->hasPages())
                <nav class="pagination" aria-label="Paginasi tiket">
                    @if($tickets->previousPageUrl())
                        <a class="button secondary" href="{{ $tickets->previousPageUrl() }}">Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $tickets->currentPage() }} dari {{ $tickets->lastPage() }}</span>
                    @if($tickets->nextPageUrl())
                        <a class="button secondary" href="{{ $tickets->nextPageUrl() }}">Berikutnya</a>
                    @endif
                </nav>
            @endif
        @endif
    </section>
@endsection
