<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('projects')
            ->where('planning_status', 'active')
            ->update(['planning_status' => 'development']);
    }

    public function down(): void
    {
        DB::table('projects')
            ->where('planning_status', 'development')
            ->update(['planning_status' => 'active']);
    }
};
