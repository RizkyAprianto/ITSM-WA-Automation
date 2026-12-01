<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CisoTicketAssignmentTest extends TestCase
{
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
    }

    public function test_admin_assigns_a_new_ticket_once_and_records_history_and_notification(): void
    {
        $admin = $this->account('admin', 'Admin Uji Disposisi');
        $officer = $this->account('petugas', 'Petugas Aktif Disposisi');
        $inactive = $this->account('petugas', 'Petugas Nonaktif Disposisi', false);
        $ticket = $this->ticket();
        $context = ['ticket' => $ticket->ticket_number, 'q' => 'CISO', 'category' => 'reset_ad', 'page' => 2];
        $detail = route('tickets.show', $context);
        $action = route('tickets.assign', $context);

        $this->actingAs($admin)->get($detail)->assertOk()->assertSee($action)
            ->assertSee('Tugaskan tiket')->assertSee($officer->name)->assertDontSee($inactive->name);
        $this->from($detail)->post($action, ['category' => 'akses_wifi', 'assigned_to' => $officer->id])
            ->assertRedirect($detail)->assertSessionHas('ticket_notice');
        $this->get($detail)->assertOk()->assertSee('Ditugaskan')->assertSee('Akses WiFi')->assertSee($officer->name)
            ->assertSee($admin->name)->assertDontSee('Tugaskan tiket');

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id, 'category' => 'akses_wifi', 'assigned_to' => $officer->id,
            'status' => 'ditugaskan', 'first_response_at' => null,
        ]);
        $this->assertNotNull(DB::table('tickets')->where('id', $ticket->id)->value('assigned_at'));
        $history = DB::table('ticket_histories')->where('ticket_id', $ticket->id)->first();
        $this->assertSame('baru', $history->old_status);
        $this->assertSame('ditugaskan', $history->new_status);
        $this->assertEquals($admin->id, $history->changed_by);
        $this->assertDatabaseHas('notification_logs', [
            'ticket_history_id' => $history->id, 'status' => 'pending', 'type' => 'status',
            'destination_chat_id' => $ticket->source_chat_id,
        ]);

        $this->postJson($action, ['category' => 'akses_wifi', 'assigned_to' => $officer->id])->assertConflict();
        $this->assertSame(1, DB::table('ticket_histories')->where('ticket_id', $ticket->id)->count());
        $this->assertSame(1, DB::table('notification_logs')->where('ticket_id', $ticket->id)->count());
    }

    public function test_assignment_rejects_officers_and_invalid_input_without_mutating_the_ticket(): void
    {
        $admin = $this->account('admin', 'Admin Uji');
        $officer = $this->account('petugas', 'Petugas Uji');
        $inactive = $this->account('petugas', 'Petugas Nonaktif Uji', false);
        $ticket = $this->ticket();
        $url = route('tickets.assign', $ticket->ticket_number);
        $valid = ['category' => 'akses_wifi', 'assigned_to' => $officer->id];

        $this->post($url, $valid)->assertRedirect(route('login'));
        $this->actingAs($officer)->get(route('tickets.show', $ticket->ticket_number))
            ->assertOk()->assertDontSee('Tugaskan tiket');
        $this->postJson($url, $valid)->assertForbidden();
        $this->actingAs($admin)->postJson($url, ['assigned_to' => $officer->id])
            ->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->postJson($url, ['category' => 'tidak-ada', 'assigned_to' => $officer->id])
            ->assertUnprocessable()->assertJsonValidationErrors('category');
        foreach ([$inactive->id, $admin->id, '999999999'] as $invalidAssignee) {
            $this->postJson($url, ['category' => 'akses_wifi', 'assigned_to' => $invalidAssignee])
                ->assertUnprocessable()->assertJsonValidationErrors('assigned_to');
        }

        $this->assertDatabaseHas('tickets', [
            'id' => $ticket->id, 'category' => null, 'assigned_to' => null, 'status' => 'baru', 'assigned_at' => null,
        ]);
        $this->assertDatabaseMissing('ticket_histories', ['ticket_id' => $ticket->id]);
        $this->assertDatabaseMissing('notification_logs', ['ticket_id' => $ticket->id]);
    }

    public function test_assigned_officer_resolves_reopens_and_closes_with_audited_timestamps(): void
    {
        $admin = $this->account('admin', 'Admin Siklus');
        $officer = $this->account('petugas', 'Petugas Siklus');
        $ticket = $this->ticket();
        $detail = route('tickets.show', ['ticket' => $ticket->ticket_number, 'q' => 'CISO', 'page' => 2]);
        $action = route('tickets.transition', ['ticket' => $ticket->ticket_number, 'q' => 'CISO', 'page' => 2]);
        $snapshot = fn () => DB::table('tickets')->where('id', $ticket->id)->first();

        $this->actingAs($admin)->post(route('tickets.assign', $ticket->ticket_number), [
            'category' => 'akses_wifi', 'assigned_to' => $officer->id,
        ])->assertRedirect();

        $this->actingAs($officer)->get($detail)->assertOk()->assertSee('Mulai proses')->assertSee($action);
        $this->post($action, ['action' => 'mulai'])->assertRedirect($detail)->assertSessionHas('ticket_notice');
        $first = $snapshot()->first_response_at;
        $this->assertNotNull($first);
        $this->assertSame('diproses', $snapshot()->status);
        $this->postJson($action, ['action' => 'mulai'])->assertConflict();
        $this->get($detail)->assertOk()->assertSee('Tandai selesai');

        $this->postJson($action, ['action' => 'selesai', 'solusi' => '   '])
            ->assertUnprocessable()->assertJsonValidationErrors('solusi');
        $this->post($action, ['action' => 'selesai', 'solusi' => 'Akses WiFi dipulihkan.'])->assertRedirect($detail);
        $this->assertSame('selesai', $snapshot()->status);
        $this->assertNotNull($snapshot()->resolved_at);
        $this->get($detail)->assertOk()->assertSee('Akses WiFi dipulihkan.')->assertSee('Buka kembali')
            ->assertSee('Konfirmasi penutupan')->assertSee('close-ticket-dialog');

        $this->postJson($action, ['action' => 'buka_kembali'])
            ->assertUnprocessable()->assertJsonValidationErrors('alasan');
        $this->post($action, ['action' => 'buka_kembali', 'alasan' => 'Gangguan muncul kembali.'])->assertRedirect($detail);
        $this->assertSame('diproses', $snapshot()->status);
        $this->assertSame($first, $snapshot()->first_response_at);
        $this->assertNull($snapshot()->resolved_at);
        $this->assertNull($snapshot()->solusi);
        $this->get($detail)->assertOk()->assertSeeInOrder(['Alasan pembukaan kembali: Gangguan muncul kembali.', 'Solusi: Akses WiFi dipulihkan.']);

        $this->post($action, ['action' => 'selesai', 'solusi' => 'Perangkat jaringan diganti.'])->assertRedirect($detail);
        $this->postJson($action, ['action' => 'tutup'])->assertUnprocessable()->assertJsonValidationErrors('confirmed');
        $this->post($action, ['action' => 'tutup', 'confirmed' => '1'])->assertRedirect($detail);
        $final = $snapshot();
        $this->assertSame('ditutup', $final->status);
        $this->assertNotNull($final->closed_at);
        $this->assertSame($first, $final->first_response_at);
        $this->assertSame('Perangkat jaringan diganti.', $final->solusi);
        $this->get($detail)->assertOk()->assertSee('Ditutup')->assertDontSee('Ubah status');
        $this->postJson($action, ['action' => 'buka_kembali', 'alasan' => 'Tidak boleh.'])->assertConflict();

        $history = DB::table('ticket_histories')->where('ticket_id', $ticket->id)->orderBy('id')->get();
        $this->assertSame(['ditugaskan', 'diproses', 'selesai', 'diproses', 'selesai', 'ditutup'], $history->pluck('new_status')->all());
        $this->assertEquals($officer->id, $history->last()->changed_by);
        $this->assertEqualsCanonicalizing($history->pluck('id')->all(), DB::table('notification_logs')
            ->where('ticket_id', $ticket->id)->where('status', 'pending')->where('type', 'status')
            ->pluck('ticket_history_id')->all());
    }

    public function test_only_admin_or_assigned_active_officer_can_change_status_and_cannot_skip_steps(): void
    {
        $admin = $this->account('admin', 'Admin Pembatasan');
        $officer = $this->account('petugas', 'Petugas Ditugaskan');
        $other = $this->account('petugas', 'Petugas Lain');
        $inactive = $this->account('petugas', 'Petugas Nonaktif', false);
        $ticket = $this->ticket();
        $action = route('tickets.transition', $ticket->ticket_number);
        $detail = route('tickets.show', $ticket->ticket_number);

        $this->post($action, ['action' => 'mulai'])->assertRedirect(route('login'));
        $this->actingAs($admin)->postJson($action, ['action' => 'tutup', 'confirmed' => true])->assertConflict();
        $this->post(route('tickets.assign', $ticket->ticket_number), [
            'category' => 'akses_wifi', 'assigned_to' => $officer->id,
        ])->assertRedirect();

        $this->actingAs($other)->get($detail)->assertOk()->assertDontSee('Mulai proses');
        $this->postJson($action, ['action' => 'mulai'])->assertForbidden();
        $this->actingAs($inactive)->postJson($action, ['action' => 'mulai'])->assertForbidden();
        $this->actingAs($admin)->postJson($action, ['action' => 'selesai', 'solusi' => 'Melompati proses.'])->assertConflict();
        $this->postJson($action, ['action' => 'tindakan-tidak-ada'])->assertUnprocessable();

        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'ditugaskan', 'first_response_at' => null]);
        $this->assertSame(1, DB::table('ticket_histories')->where('ticket_id', $ticket->id)->count());
        $this->assertSame(1, DB::table('notification_logs')->where('ticket_id', $ticket->id)->count());

        $this->post($action, ['action' => 'mulai'])->assertRedirect();
        $this->assertDatabaseHas('tickets', ['id' => $ticket->id, 'status' => 'diproses']);
    }

    private function account(string $role, string $name, bool $isActive = true): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => $name, 'email' => Str::uuid().'@example.test', 'role' => $role,
            'is_active' => $isActive, 'password' => 'fixture-no-login',
        ]);

        return User::query()->findOrFail($id);
    }

    private function ticket(): object
    {
        $employee = DB::table('employees')->insertGetId([
            'nip' => 'uji-'.Str::uuid(), 'nama' => 'Pelapor Uji',
            'no_wa' => '1202'.fake()->unique()->numerify('#######'), 'unit_kerja' => 'Cabang Uji',
        ]);
        $source = Str::upper(Str::random(12));
        $id = DB::table('tickets')->insertGetId([
            'employee_id' => $employee, 'ticket_number' => 'CISO-ASSIGN-'.$source, 'status' => 'baru',
            'reported_name' => 'Pelapor Uji', 'reported_unit' => 'Cabang Uji',
            'ip_address' => '192.0.2.23', 'hostname' => 'LAB-23', 'keperluan' => 'Uji disposisi akses WiFi.',
            'source_session_id' => 'fixture-ciso', 'source_message_id' => $source, 'source_chat_id' => '12025550100@c.us',
            'created_at' => now(),
        ]);

        return DB::table('tickets')->where('id', $id)->first();
    }
}
