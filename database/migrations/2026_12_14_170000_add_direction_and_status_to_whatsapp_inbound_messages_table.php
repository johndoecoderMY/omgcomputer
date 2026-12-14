<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_inbound_messages', function (Blueprint $table): void {
            $table->string('direction', 16)->default('inbound');
            $table->string('status', 32)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('whatsapp_inbound_messages', function (Blueprint $table): void {
            $table->dropColumn(['direction', 'status']);
        });
    }
};
