<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->string('direction', 10)->default('outbound')->after('uuid')->index();
            $table->string('from', 20)->nullable()->after('direction')->index();
            $table->string('contact_name')->nullable()->after('to');
            $table->json('payload')->nullable()->after('template');
            $table->timestamp('delivered_at')->nullable()->after('sent_at');
            $table->timestamp('read_at')->nullable()->after('delivered_at');
            $table->index('to');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropIndex(['to']);
            $table->dropIndex(['from']);
            $table->dropIndex(['direction']);
            $table->dropColumn(['direction', 'from', 'contact_name', 'payload', 'delivered_at', 'read_at']);
        });
    }
};
