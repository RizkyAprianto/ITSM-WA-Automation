<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const STATUSES = ['baru', 'ditugaskan', 'diproses', 'selesai', 'ditutup'];

    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('nip')->unique();
            $table->string('nama', 100);
            $table->string('no_wa', 15)->unique();
            $table->string('unit_kerja');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->foreignId('employee_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->restrictOnDelete();
            $table->enum('category', [
                'reset_ad', 'unlock_ad', 'akses_usb', 'akses_wifi',
                'akses_usb_wifi', 'hardening_laptop', 'hardening_komputer',
            ])->nullable();
            $table->string('reported_name', 100);
            $table->string('reported_unit');
            $table->string('ip_address', 15);
            $table->string('hostname', 63);
            $table->text('keperluan');
            $table->enum('status', self::STATUSES)->default('baru');
            $table->string('source_session_id');
            $table->string('source_message_id');
            $table->string('source_chat_id');
            $table->timestampTz('assigned_at')->nullable();
            $table->timestampTz('first_response_at')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampTz('closed_at')->nullable();
            $table->timestampsTz();
            $table->unique(['source_session_id', 'source_message_id']);
            $table->index(['assigned_to', 'status']);
            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->index()->constrained()->restrictOnDelete();
            $table->string('file_name');
            $table->string('file_path')->unique();
            $table->string('mime_type');
            $table->integer('file_size');
            $table->timestampsTz();
        });

        Schema::create('ticket_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('changed_by')->nullable()->index()->constrained('users')->restrictOnDelete();
            $table->enum('old_status', self::STATUSES)->nullable();
            $table->enum('new_status', self::STATUSES);
            $table->text('note')->nullable();
            $table->timestampsTz();
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->foreignId('ticket_history_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->string('destination_chat_id');
            $table->enum('type', ['konfirmasi', 'status', 'penolakan']);
            $table->text('message');
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestampTz('queued_at');
            $table->timestampTz('sent_at')->nullable();
            $table->integer('latency_ms')->nullable();
            $table->text('last_error')->nullable();
            $table->timestampsTz();
            $table->index(['status', 'queued_at']);
        });

        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            $table->string('source_session_id')->nullable();
            $table->string('message_id')->nullable();
            $table->string('delivery_key')->nullable();
            $table->string('sender_number', 15)->nullable();
            $table->jsonb('payload')->nullable();
            $table->boolean('signature_valid');
            $table->string('result', 32);
            $table->foreignId('ticket_id')->nullable()->index()->constrained()->restrictOnDelete();
            $table->timestampTz('received_at')->index();
            $table->timestampsTz();
            $table->index(['source_session_id', 'message_id']);
        });

        DB::statement("CREATE UNIQUE INDEX webhook_logs_terminal_delivery_unique ON webhook_logs (delivery_key) WHERE signature_valid AND delivery_key IS NOT NULL AND result NOT IN ('duplikat', 'gagal_sementara')");
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('ticket_histories');
        Schema::dropIfExists('ticket_attachments');
        Schema::dropIfExists('tickets');
        Schema::dropIfExists('employees');
    }
};
