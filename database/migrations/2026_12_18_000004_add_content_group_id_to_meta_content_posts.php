<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meta_content_posts', function (Blueprint $table): void {
            $table->uuid('content_group_id')->nullable()->after('created_by')->index();
        });
    }

    public function down(): void
    {
        Schema::table('meta_content_posts', function (Blueprint $table): void {
            $table->dropIndex(['content_group_id']);
            $table->dropColumn('content_group_id');
        });
    }
};
