@if($value)
    @php
        // Ticket timestamps written by Query Builder store the application's wall time.
        $local = \Illuminate\Support\Carbon::parse($value)
            ->shiftTimezone(config('app.timezone'))->timezone('Asia/Jakarta');
    @endphp
    <time datetime="{{ $local->toIso8601String() }}">{{ $local->format('d/m/Y H:i') }}</time>
@else
    <span>—</span>
@endif
