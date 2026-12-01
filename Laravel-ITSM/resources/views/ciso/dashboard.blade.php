@extends('ciso.layout')
@section('title', 'Dashboard')
@section('content')
    <div class="page-heading">
        <h1>Dashboard</h1>
        <p class="muted">Ringkasan tiket Divisi CISO berdasarkan status.</p>
    </div>
    <section aria-label="Ringkasan status" class="summary">
        @foreach($statuses as $value => $label)
            <a class="summary-item" href="{{ route('tickets.index', ['status' => $value]) }}">
                <span>{{ $label }}</span>
                <strong>{{ number_format($totals[$value] ?? 0, 0, ',', '.') }}</strong>
            </a>
        @endforeach
    </section>
    <section class="panel" aria-labelledby="recent-title">
        <header class="panel-heading">
            <h2 id="recent-title">Tiket terbaru</h2>
            <a class="button secondary" href="{{ route('tickets.index') }}">Lihat semua tiket</a>
        </header>
        @if($tickets->isEmpty())
            <p class="empty">Belum ada tiket yang masuk.</p>
        @else
            @include('ciso.ticket-table', ['ticketContext' => ['from' => 'dashboard']])
        @endif
    </section>
@endsection
