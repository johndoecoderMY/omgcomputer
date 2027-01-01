<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meta_content_posts', function (Blueprint $table): void {
            $table->longText('caption_html')->nullable()->after('caption');
        });
    }

    public function down(): void
    {
        Schema::table('meta_content_posts', function (Blueprint $table): void {
            $table->dropColumn('caption_html');
        });
    }
};
