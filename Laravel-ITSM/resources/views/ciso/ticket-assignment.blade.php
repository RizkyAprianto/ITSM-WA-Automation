@can('assign', $ticket)
    @if($ticket->status === 'baru')
        @if($eligibleAssignees->isEmpty())
            <p class="assignment-empty muted">Belum ada Petugas CISO aktif yang bisa ditugaskan.</p>
        @else
            <form method="post" class="assignment-form"
                  action="{{ route('tickets.assign', ['ticket' => $ticket->ticket_number] + $ticketContext) }}">
                @csrf
                <h3>Disposisi tiket</h3>
                <div class="field">
                    <label for="assign-category">Kategori layanan</label>
                    <select id="assign-category" name="category" required
                            @error('category') aria-invalid="true" aria-describedby="assign-category-error" @enderror>
                        <option value="">Pilih kategori</option>
                        @foreach($categories as $key => $label)
                            <option value="{{ $key }}" @selected(old('category', $ticket->category) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category')
                        <span class="field-error" id="assign-category-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <div class="field">
                    <label for="assign-officer">Petugas CISO</label>
                    <select id="assign-officer" name="assigned_to" required
                            @error('assigned_to') aria-invalid="true" aria-describedby="assign-officer-error" @enderror>
                        <option value="">Pilih petugas aktif</option>
                        @foreach($eligibleAssignees as $member)
                            <option value="{{ $member->id }}" @selected(old('assigned_to') === (string) $member->id)>{{ $member->name }}</option>
                        @endforeach
                    </select>
                    @error('assigned_to')
                        <span class="field-error" id="assign-officer-error" role="alert">{{ $message }}</span>
                    @enderror
                </div>
                <button type="submit" class="button primary">Tugaskan tiket</button>
            </form>
        @endif
    @endif
@endcan
