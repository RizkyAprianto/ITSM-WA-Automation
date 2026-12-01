<?php

use App\Services\WhatsAppNotificationWorker;

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('itsm:whatsapp-worker {--once : Proses antrean yang siap lalu berhenti} {--ticket=* : Batasi ke nomor tiket ini}', function (WhatsAppNotificationWorker $worker) {
    $processed = 0;
    while (true) {
        if ($worker->processNext($this->option('ticket'))) {
            $processed++;

            continue;
        }
        if ($this->option('once')) {
            $this->info("Notifikasi diproses: {$processed}");

            return 0;
        }
        sleep(2);
    }
})->purpose('Kirim konfirmasi tiket Baru dan balasan validasi melalui OpenWA');
