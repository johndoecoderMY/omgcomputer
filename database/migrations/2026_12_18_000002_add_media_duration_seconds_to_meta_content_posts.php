<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meta_content_posts', function (Blueprint $table): void {
            $table->decimal('media_duration_seconds', 10, 3)->nullable()->after('media_path');
        });
    }

    public function down(): void
    {
        Schema::table('meta_content_posts', function (Blueprint $table): void {
            $table->dropColumn('media_duration_seconds');
        });
    }
};
