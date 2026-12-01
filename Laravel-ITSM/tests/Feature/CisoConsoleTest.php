<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CisoConsoleTest extends TestCase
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

    public function test_login_logout_and_inactive_account(): void
    {
        $admin = $this->account('admin', 'Admin Pengujian');
        $inactive = $this->account('petugas', 'Petugas Nonaktif', false);

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('tickets.index'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee('Bank Jatim');

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $admin['email'], 'password' => 'Salah123!',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $inactive['email'], 'password' => 'CisoFixture-2026!',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->login($admin);
        $this->get(route('dashboard'))->assertOk()->assertSee('Admin CISO')->assertSee('Ditutup')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_assigned_and_unassigned_ticket_search_filters_and_pagination(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-01 12:34:00', 'UTC'));
        $officer = $this->account('petugas', 'Petugas Pengujian');
        $other = $this->account('petugas', 'Petugas Kedua');
        $token = Str::upper(Str::random(10));
        $employee = DB::table('employees')->insertGetId([
            'nip' => 'uji-'.Str::uuid(), 'nama' => 'Pelapor Pengujian',
            'no_wa' => '1202'.fake()->unique()->numerify('#######'), 'unit_kerja' => 'Cabang Uji',
        ]);

        for ($i = 1; $i <= 16; $i++) {
            $this->ticket($employee, $token.'-'.sprintf('%02d', $i), $officer['id'], 'ditugaskan', 'akses_usb');
        }
        $this->ticket($employee, $token.'-LAIN', $other['id'], 'ditugaskan', 'akses_wifi');
        $this->ticket($employee, $token.'-BARU', null, 'baru', null);

        $this->login($officer);
        $this->get(route('dashboard'))->assertOk()->assertSee('Petugas CISO')->assertSee('Tiket terbaru');
        $this->get(route('tickets.index', ['q' => strtolower($token).'-lain']))
            ->assertOk()->assertSee($token.'-LAIN')->assertDontSee($token.'-BARU')
            ->assertSee('01/12/2026 19:34');
        $this->get(route('tickets.index', ['q' => 'Pelapor Pengujian', 'status' => 'baru', 'assignee' => 'none']))
            ->assertOk()->assertSee($token.'-BARU')->assertDontSee($token.'-LAIN');

        $filters = ['q' => $token, 'status' => 'ditugaskan', 'category' => 'akses_usb', 'assignee' => $officer['id']];
        $this->get(route('tickets.index', $filters))->assertOk()
            ->assertSee('16 tiket')->assertSee($token.'-16')->assertDontSee($token.'-01')
            ->assertDontSee($token.'-LAIN')->assertSee('Berikutnya')
            ->assertSee('category=akses_usb')->assertSee('page=2');
        $this->get(route('tickets.index', $filters + ['page' => 2]))
            ->assertOk()->assertSee('Halaman 2 dari 2')->assertSee($token.'-01')->assertDontSee($token.'-16');

        $this->get(route('tickets.index', ['q' => $token.'%']))
            ->assertOk()->assertSee('Tidak ada tiket yang cocok dengan filter ini.')->assertSee('Hapus filter');
        $this->get(route('tickets.index', ['status' => 'tidak-ada']))
            ->assertRedirect(route('tickets.index'))->assertSessionHasErrors('status');

        DB::table('users')->where('id', $officer['id'])->update(['is_active' => false]);
        auth()->forgetGuards();
        $this->get(route('tickets.index'))->assertForbidden();
    }

    public function test_incorrect_password_attempts_are_rate_limited(): void
    {
        $admin = $this->account('admin', 'Admin Pembatasan');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('login.store'), ['email' => $admin['email'], 'password' => 'Salah123!'])
                ->assertUnprocessable();
        }

        $this->postJson(route('login.store'), ['email' => $admin['email'], 'password' => 'CisoFixture-2026!'])
            ->assertUnprocessable()->assertJsonValidationErrors('email')->assertSee('Terlalu banyak percobaan');
        $this->assertGuest();
    }

    private function account(string $role, string $name, bool $active = true): array
    {
        $email = Str::uuid().'@example.test';
        $id = DB::table('users')->insertGetId([
            'email' => $email, 'name' => $name, 'role' => $role,
            'is_active' => $active, 'password' => Hash::make('CisoFixture-2026!'),
        ]);

        return ['email' => $email, 'id' => $id];
    }

    private function login(array $account): void
    {
        $this->post(route('login.store'), ['email' => $account['email'], 'password' => 'CisoFixture-2026!'])
            ->assertRedirect();
        $this->assertAuthenticated();
    }

    private function ticket(int $employee, string $number, ?int $assignee, string $status, ?string $category): void
    {
        DB::table('tickets')->insert([
            'ticket_number' => $number, 'employee_id' => $employee, 'assigned_to' => $assignee,
            'status' => $status, 'category' => $category, 'reported_name' => 'Pelapor Pengujian',
            'reported_unit' => 'Cabang Uji', 'ip_address' => '192.0.2.10', 'hostname' => 'PC-UJI',
            'keperluan' => 'Pengujian daftar tiket.', 'source_session_id' => 'fixture-ciso',
            'source_message_id' => $number, 'source_chat_id' => '12025550100@c.us',
            'created_at' => now(),
        ]);
    }
}
