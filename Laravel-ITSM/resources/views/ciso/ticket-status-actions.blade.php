@if($statusActions !== [])
    @php($statusActionUrl = route('tickets.transition', ['ticket' => $ticket->ticket_number] + $ticketContext))
    <div class="status-actions">
        <h3>Ubah status</h3>
        @if(in_array('mulai', $statusActions, true))
            <form method="post" action="{{ $statusActionUrl }}">
                @csrf
                <button type="submit" class="button primary" name="action" value="mulai">Mulai proses</button>
            </form>
        @endif
        @if(in_array('selesai', $statusActions, true))
            <form method="post" action="{{ $statusActionUrl }}">
                @csrf
                <input type="hidden" name="action" value="selesai">
                <div class="field">
                    <label for="ticket-solution">Solusi</label>
                    <textarea id="ticket-solution" name="solusi" required maxlength="2000"
                              @error('solusi') aria-invalid="true" aria-describedby="ticket-solution-error" @enderror>{{ old('solusi') }}</textarea>
                    @error('solusi')
                        <span class="field-error" id="ticket-solution-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <button type="submit" class="button primary">Tandai selesai</button>
            </form>
        @endif
        @if(in_array('buka_kembali', $statusActions, true))
            <form method="post" action="{{ $statusActionUrl }}">
                @csrf
                <input type="hidden" name="action" value="buka_kembali">
                <div class="field">
                    <label for="ticket-reopen-reason">Alasan pembukaan kembali</label>
                    <textarea id="ticket-reopen-reason" name="alasan" required maxlength="2000"
                              @error('alasan') aria-invalid="true" aria-describedby="ticket-reopen-error" @enderror>{{ old('alasan') }}</textarea>
                    @error('alasan')
                        <span class="field-error" id="ticket-reopen-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <button type="submit" class="button secondary">Buka kembali</button>
            </form>
        @endif
        @if(in_array('tutup', $statusActions, true))
            <button type="button" id="open-close-ticket" class="button primary" hidden>Tutup tiket</button>
            <details id="close-ticket-fallback" class="close-fallback">
                <summary class="button primary">Tutup tiket</summary>
                <form id="close-ticket-form" method="post" action="{{ $statusActionUrl }}">
                    @csrf
                    <input type="hidden" name="action" value="tutup">
                    <p>Tiket <strong>{{ $ticket->ticket_number }}</strong> akan ditutup secara permanen setelah penyelesaian dikonfirmasi.</p>
                    <div class="status-dialog-actions">
                        <button type="button" id="cancel-close-ticket" class="button secondary" hidden>Batal</button>
                        <button type="submit" name="confirmed" value="1" class="button primary">Konfirmasi penutupan</button>
                    </div>
                </form>
            </details>
            <dialog id="close-ticket-dialog" class="status-dialog" aria-labelledby="close-ticket-title">
                <h3 id="close-ticket-title">Konfirmasi penutupan</h3>
            </dialog>
            <script>
                (() => {
                    const dialog = document.getElementById('close-ticket-dialog');
                    if (typeof dialog.showModal !== 'function') return;
                    const open = document.getElementById('open-close-ticket');
                    const cancel = document.getElementById('cancel-close-ticket');
                    dialog.append(document.getElementById('close-ticket-form'));
                    document.getElementById('close-ticket-fallback').hidden = true;
                    open.hidden = false;
                    cancel.hidden = false;
                    open.addEventListener('click', () => {
                        dialog.showModal();
                        cancel.focus();
                    });
                    cancel.addEventListener('click', () => dialog.close());
                    dialog.addEventListener('close', () => open.focus());
                })();
            </script>
            @error('confirmed')
                <span class="field-error" role="alert">{{ $message }}</span>
            @enderror
        @endif
    </div>
@endif
