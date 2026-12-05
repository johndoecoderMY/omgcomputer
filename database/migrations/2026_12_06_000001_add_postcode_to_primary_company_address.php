<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const CURRENT_ADDRESS = "2237 Jalan Seksyen 2/7\nTaman Bandar Barat\nKampar, Perak";
    private const UPDATED_ADDRESS = "2237 Jalan Seksyen 2/7\nTaman Bandar Barat\n31900 Kampar, Perak";

    public function up(): void
    {
        if (! Schema::hasTable('company_profiles') || ! Schema::hasColumn('company_profiles', 'address')) {
            return;
        }

        DB::table('company_profiles')
            ->where('id', 'primary')
            ->where('address', self::CURRENT_ADDRESS)
            ->update([
                'address' => self::UPDATED_ADDRESS,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('company_profiles') || ! Schema::hasColumn('company_profiles', 'address')) {
            return;
        }

        DB::table('company_profiles')
            ->where('id', 'primary')
            ->where('address', self::UPDATED_ADDRESS)
            ->update([
                'address' => self::CURRENT_ADDRESS,
                'updated_at' => now(),
            ]);
    }
};
