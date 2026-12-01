<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

final class WhatsAppIntakeTest extends TestCase
{
    private const SECRET = 'itsm-local-fixture-secret';
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAACklEQVR4nGNgAAIAAAUAAen63NgAAAAASUVORK5CYII=';
    private const PHONE = '12025550181';
    private const NIP = '000201410';
    private string $session;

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
            'openwa.base_url' => 'http://gateway.test',
            'openwa.api_key' => 'fixture-api-key',
            'openwa.webhook_secret' => self::SECRET,
        ]);
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(function () {
            DB::connection()->rollBack(0);
        });

        Storage::fake('ticket_attachments');
        Http::preventStrayRequests();
        $this->session = 'fixture-'.Str::uuid();
        DB::table('employees')->insert([
            ['nip' => self::NIP, 'nama' => 'Pegawai Fiktif', 'no_wa' => self::PHONE, 'unit_kerja' => 'Cabang Uji', 'is_active' => true],
            ['nip' => '000201411', 'nama' => 'Pegawai Nonaktif', 'no_wa' => '12025550182', 'unit_kerja' => 'Cabang Uji', 'is_active' => false],
        ]);
    }

    public function test_hmac_ignore_and_sender_validation(): void
    {
        $payload = $this->payload('hmac');
        $this->submit($payload, 'missing')->assertUnauthorized();
        $this->submit($payload, 'wrong')->assertUnauthorized();
        $this->submit($this->payload('chat', ['body' => 'Obrolan biasa']))->assertJsonPath('result', 'diabaikan');
        $this->submit(['event' => 'message.sent'])->assertJsonPath('result', 'diabaikan');

        foreach ([
            ['unknown', ['from' => '12025550183@c.us'], 'tidak_terdaftar'],
            ['inactive', ['from' => '12025550182@c.us'], 'tidak_terdaftar'],
            ['nip', ['body' => str_replace(self::NIP, '99999999', $this->template())], 'nip_tidak_sesuai'],
        ] as [$id, $overrides, $reason]) {
            $this->submit($this->payload($id, $overrides))->assertOk()->assertJsonPath('result', $reason);
            $this->assertDatabaseHas('webhook_logs', ['source_session_id' => $this->session, 'message_id' => $id, 'result' => $reason]);
        }

        Http::fake(['gateway.test/*/contacts/*/phone' => Http::response(['phone' => null])]);
        $this->submit($this->payload('lid-unknown', ['from' => '12025550181@lid', 'chatId' => '12025550181@lid']))
            ->assertOk()->assertJsonPath('result', 'tidak_terdaftar');
        $this->assertSame(0, $this->ticketCount());
    }

    public function test_template_ticket_pending_confirmation_and_replays(): void
    {
        $first = $this->payload('plain');
        $number = $this->submit($first)->assertOk()->assertJsonPath('result', 'diterima')->json('ticket_number');
        $this->assertMatchesRegularExpression('/^CISO-\d{8}-\d{4}$/', $number);

        $this->submit($first)->assertOk()->assertJsonPath('result', 'duplikat');
        $sameDelivery = $this->payload('other-message');
        $sameDelivery['idempotencyKey'] = $first['idempotencyKey'];
        $this->submit($sameDelivery)->assertOk()->assertJsonPath('result', 'duplikat');
        $first['idempotencyKey'] .= '-new-delivery';
        $this->submit($first)->assertOk()->assertJsonPath('result', 'duplikat');

        $ticket = DB::table('tickets')->where('source_session_id', $this->session)->where('source_message_id', 'plain')->first();
        $this->assertSame('baru', $ticket->status);
        $this->assertSame(1, DB::table('ticket_histories')->where('ticket_id', $ticket->id)->where('new_status', 'baru')->count());
        $this->assertSame(1, DB::table('notification_logs')->where('ticket_id', $ticket->id)->where('status', 'pending')->count());
        $this->assertSame(1, $this->ticketCount());

        $this->submit($this->payload('request', ['body' => "REQUEST\r\n".$this->template()."\nWaktu: 10.00 WIB."]))
            ->assertOk()->assertJsonPath('result', 'diterima');

        foreach ([
            'unit' => str_replace('Cabang Uji', '', $this->template()),
            'ip' => str_replace('192.168.10.23', '256.168.10.23', $this->template()),
            'duplicate-field' => "Nama: Nama Ganda\n".$this->template(),
        ] as $id => $body) {
            $this->submit($this->payload($id, ['body' => $body]))->assertOk()->assertJsonPath('result', 'template_salah');
        }

        foreach ([9 => 'template_salah', 10 => 'diterima', 1000 => 'diterima', 1001 => 'template_salah'] as $length => $result) {
            $this->submit($this->payload('length-'.$length, ['body' => $this->template(str_repeat('x', $length))]))
                ->assertOk()->assertJsonPath('result', $result);
        }
        $this->assertSame(4, $this->ticketCount());
    }

    public function test_media_is_private_bounded_and_can_be_fetched_from_gateway(): void
    {
        $inline = $this->payload('inline', ['type' => 'image', 'media' => [
            'filename' => '../fixture.png', 'mimetype' => 'image/png', 'data' => self::PNG,
        ]]);
        $this->submit($inline)->assertOk()->assertJsonPath('result', 'diterima');
        $this->submit($inline)->assertOk()->assertJsonPath('result', 'duplikat');

        Http::fake([
            'gateway.test/*/contacts/*/phone' => Http::response(['phone' => self::PHONE]),
            'gateway.test/*/messages/*/media' => Http::response(base64_decode(self::PNG, true), 200, ['Content-Type' => 'image/png']),
        ]);
        $this->submit($this->payload('remote', ['from' => '91837352@lid', 'chatId' => '91837352@lid', 'type' => 'image', 'media' => [
            'filename' => 'remote.png', 'mimetype' => 'image/png', 'omitted' => true,
        ]]))->assertOk()->assertJsonPath('result', 'diterima');
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/contacts/91837352%40lid/phone'));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/messages/91837352%40lid/remote/media') && $request->hasHeader('X-API-Key', 'fixture-api-key'));

        $pdf = "%PDF-1.4\n%%EOF\n";
        $atLimit = str_pad($pdf, 5_000_000, ' ');
        $this->submit($this->payload('limit', ['type' => 'document', 'media' => [
            'filename' => 'at-limit.pdf', 'data' => base64_encode($atLimit),
        ]]))->assertOk()->assertJsonPath('result', 'diterima');
        $this->submit($this->payload('over-limit', ['type' => 'document', 'media' => [
            'filename' => 'over-limit.pdf', 'data' => base64_encode($atLimit.' '),
        ]]))->assertOk()->assertJsonPath('result', 'lampiran_tidak_valid');
        $this->submit($this->payload('spoofed', ['type' => 'image', 'media' => [
            'filename' => 'spoof.png', 'mimetype' => 'image/png', 'data' => base64_encode('<html>fake</html>'),
        ]]))->assertOk()->assertJsonPath('result', 'lampiran_tidak_valid');

        $files = DB::table('ticket_attachments')->join('tickets', 'tickets.id', '=', 'ticket_attachments.ticket_id')
            ->where('tickets.source_session_id', $this->session)->get(['file_path', 'file_name', 'file_size']);
        $this->assertCount(3, $files);
        $this->assertCount(3, Storage::disk('ticket_attachments')->allFiles('tickets'));
        $this->assertFalse(config('filesystems.disks.ticket_attachments.serve'));
        $this->assertSame('private', config('filesystems.disks.ticket_attachments.visibility'));
        foreach ($files as $file) {
            Storage::disk('ticket_attachments')->assertExists($file->file_path);
            Storage::disk('public')->assertMissing($file->file_path);
            $this->assertContains($this->get('/storage/'.$file->file_path)->status(), [403, 404]);
        }
        $this->assertTrue($files->contains('file_name', 'fixture.png'));
        $this->assertTrue($files->contains('file_size', 5_000_000));
        $this->assertSame(3, $this->ticketCount());
    }

    private function ticketCount(): int
    {
        return DB::table('tickets')->where('source_session_id', $this->session)->count();
    }

    private function template(string $detail = 'Komputer tidak dapat mengakses jaringan kantor.'): string
    {
        return "Nama: Pegawai Fiktif\nNIP: ".self::NIP."\nDivisi / Cabang : Cabang Uji\nIP Address: 192.168.10.23\nHostname: BJ-UJI-023\nKeperluan: ".$detail;
    }

    private function payload(string $messageId, array $overrides = []): array
    {
        return [
            'event' => 'message.received',
            'sessionId' => $this->session,
            'idempotencyKey' => $this->session.'-'.$messageId,
            'data' => $overrides + [
                'id' => $messageId,
                'from' => self::PHONE.'@c.us',
                'chatId' => self::PHONE.'@c.us',
                'kind' => 'individual',
                'type' => 'text',
                'body' => $this->template(),
            ],
        ];
    }

    private function submit(array $payload, string $signature = 'valid'): TestResponse
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        if ($signature !== 'missing') {
            $headers['HTTP_X_OPENWA_SIGNATURE'] = 'sha256='.($signature === 'wrong' ? str_repeat('0', 64) : hash_hmac('sha256', $body, self::SECRET));
        }

        return $this->call('POST', '/api/webhook/whatsapp', [], [], [], $headers, $body);
    }
}
