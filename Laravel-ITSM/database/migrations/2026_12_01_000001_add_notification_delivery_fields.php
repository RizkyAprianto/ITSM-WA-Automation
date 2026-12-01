<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->string('source_session_id')->nullable();
            $table->string('gateway_message_id')->nullable();
            $table->timestampTz('first_attempt_at')->nullable();
            $table->timestampTz('next_attempt_at')->nullable();
            $table->index(['type', 'source_session_id', 'destination_chat_id', 'queued_at'], 'notification_recipient_recent_index');
        });
    }

    public function down(): void
    {
        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex('notification_recipient_recent_index');
            $table->dropColumn(['source_session_id', 'gateway_message_id', 'first_attempt_at', 'next_attempt_at']);
        });
    }
};
