<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CisoTicketDetailTest extends TestCase
{
    private const PDF = "%PDF-1.4\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('ITSM_PG_E2E') !== '1') {
            $this->markTestSkipped('Set ITSM_PG_E2E=1 untuk memakai PostgreSQL Laragon.');
        }

        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.url' => null,
            'database.connections.pgsql.host' => '127.0.0.1',
            'database.connections.pgsql.port' => 5432,
            'database.connections.pgsql.database' => 'itsm_helpdesk',
            'database.connections.pgsql.username' => 'itsm_app',
        ]);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::connection()->rollBack(0));
        Storage::fake('ticket_attachments');
    }

    public function test_detail_shows_request_solution_history_and_preserves_list_context(): void
    {
        $officer = $this->account('petugas');
        $ticket = $this->ticket('Perangkat sudah diperbarui.', $officer->id);
        DB::table('ticket_histories')->insert([
            ['ticket_id' => $ticket['id'], 'old_status' => null, 'new_status' => 'baru',
                'note' => 'Tiket dibuat oleh sistem.', 'changed_by' => null, 'created_at' => now()->subMinute()],
            ['ticket_id' => $ticket['id'], 'old_status' => 'diproses', 'new_status' => 'selesai',
                'note' => 'Perubahan terakhir.', 'changed_by' => $officer->id, 'created_at' => now()],
        ]);

        $filters = ['q' => $ticket['number'], 'status' => 'selesai', 'category' => 'reset_ad',
            'assignee' => (string) $officer->id, 'page' => 2];
        $detail = route('tickets.show', ['ticket' => $ticket['number']] + $filters);
        $this->actingAs($this->account('admin'));
        $this->get(route('tickets.index', ['q' => $ticket['number']]))
            ->assertOk()->assertSee(route('tickets.show', ['ticket' => $ticket['number'], 'q' => $ticket['number']]));
        $this->get($detail)->assertOk()
            ->assertSee('Pelapor & Tim')->assertSee('00081022')->assertSee('Cabang Uji')
            ->assertSee('192.0.2.22')->assertSee('LAB-22')->assertSee('Keperluan untuk pengujian.')
            ->assertSee('Perangkat sudah diperbarui.')->assertSee('Reset login AD')->assertSee($officer->name)
            ->assertSeeInOrder(['Perubahan terakhir.', 'Tiket dibuat oleh sistem.'])
            ->assertSee(route('tickets.index', $filters));

        $noSolution = $this->ticket();
        $this->get(route('tickets.show', $noSolution['number']))->assertOk()
            ->assertSee('Solusi belum dicatat.')->assertSee('Tidak ada lampiran pada tiket ini.')
            ->assertSee('Belum ada riwayat.');
        $this->get(route('tickets.show', ['ticket' => $noSolution['number'], 'from' => 'dashboard']))
            ->assertOk()->assertSee('Kembali ke dashboard');
    }

    public function test_private_preview_download_and_ticket_scope_are_enforced(): void
    {
        $ticket = $this->ticket();
        $other = $this->ticket();
        $pdf = $this->file($ticket['id'], 'bukti-ö.pdf', 'application/pdf', self::PDF);
        $png = $this->file($ticket['id'], 'bukti.png', 'image/png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGNgAAIAAAUAAen63NgAAAAASUVORK5CYII='));
        $docx = $this->file($ticket['id'], 'dokumen.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'test bytes');
        $missing = $this->file($ticket['id'], 'hilang.pdf', 'application/pdf', null);
        $preview = route('tickets.attachments', [$ticket['number'], $pdf, 'lihat']);
        $download = route('tickets.attachments', [$ticket['number'], $pdf, 'unduh']);

        $this->get(route('tickets.show', $ticket['number']))->assertRedirect(route('login'));
        $this->get($preview)->assertRedirect(route('login'));
        $this->get($download)->assertRedirect(route('login'));
        $this->actingAs($this->account('petugas', false))->get($preview)->assertForbidden();

        foreach (['admin', 'petugas'] as $role) {
            $this->actingAs($this->account($role));
            $this->get(route('tickets.show', $ticket['number']))->assertOk()
                ->assertSee('bukti-ö.pdf')->assertSee($preview)->assertSee($download)
                ->assertDontSee(route('tickets.attachments', [$ticket['number'], $docx, 'lihat']));
            $response = $this->get($preview)->assertOk()
                ->assertHeader('Content-Type', 'application/pdf')->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Cache-Control', 'no-store, private');
            $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
            $this->assertSame(self::PDF, $response->baseResponse->getFile()->getContent());
            $downloaded = $this->get($download)->assertOk()->assertHeader('Content-Type', 'application/octet-stream');
            $this->assertStringStartsWith('attachment;', $downloaded->headers->get('Content-Disposition'));
        }

        $this->get(route('tickets.attachments', [$other['number'], $pdf, 'unduh']))->assertNotFound();
        $this->get(route('tickets.attachments', [$ticket['number'], $docx, 'lihat']))->assertNotFound();
        $this->get(route('tickets.attachments', [$ticket['number'], $docx, 'unduh']))->assertOk();
        $this->get(route('tickets.attachments', [$ticket['number'], $png, 'lihat']))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('tickets.attachments', [$ticket['number'], $missing, 'lihat']))->assertNotFound();
        $public = $this->get('/storage/tickets/'.$ticket['id'].'/bukti-%C3%B6.pdf');
        $this->assertContains($public->getStatusCode(), [403, 404]);
    }

    private function account(string $role, bool $active = true): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => 'Akun Uji '.Str::random(6), 'email' => Str::uuid().'@example.test',
            'role' => $role, 'is_active' => $active, 'password' => 'fixture-no-login',
        ]);

        return User::findOrFail($id);
    }

    private function ticket(?string $solution = null, ?int $assignedTo = null): array
    {
        $employee = DB::table('employees')->where('nip', '00081022')->value('id') ?? DB::table('employees')->insertGetId([
            'nip' => '00081022', 'nama' => 'Pelapor & Tim', 'no_wa' => '1202'.fake()->unique()->numerify('#######'),
            'unit_kerja' => 'Cabang Uji',
        ]);
        $number = 'CISO-DETAIL-'.Str::upper(Str::random(12));
        $id = DB::table('tickets')->insertGetId([
            'ticket_number' => $number, 'employee_id' => $employee, 'assigned_to' => $assignedTo,
            'status' => $solution ? 'selesai' : 'baru', 'category' => $solution ? 'reset_ad' : null,
            'reported_name' => 'Pelapor & Tim', 'reported_unit' => 'Cabang Uji',
            'ip_address' => '192.0.2.22', 'hostname' => 'LAB-22', 'keperluan' => 'Keperluan untuk pengujian.',
            'solusi' => $solution, 'source_session_id' => 'fixture-detail', 'source_message_id' => $number,
            'source_chat_id' => '12025550100@c.us', 'created_at' => now(),
        ]);

        return ['id' => $id, 'number' => $number];
    }

    private function file(int $ticket, string $name, string $mime, ?string $contents): int
    {
        $path = "tickets/{$ticket}/{$name}";
        if ($contents !== null) {
            Storage::disk('ticket_attachments')->put($path, $contents);
        }

        return DB::table('ticket_attachments')->insertGetId([
            'ticket_id' => $ticket, 'file_name' => $name, 'file_path' => $path,
            'mime_type' => $mime, 'file_size' => strlen($contents ?? ''),
        ]);
    }
}
