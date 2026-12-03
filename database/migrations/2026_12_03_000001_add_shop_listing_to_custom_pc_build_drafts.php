<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('custom_pc_build_drafts', function (Blueprint $table): void {
            $table->foreignId('listed_inventory_part_id')
                ->nullable()
                ->unique()
                ->constrained('inventory_parts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('custom_pc_build_drafts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('listed_inventory_part_id');
        });
    }
};
