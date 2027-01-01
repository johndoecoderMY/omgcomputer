<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('product_services')->where('id', 'website-design-development')->update([
            'is_active' => true,
            'deleted_at' => null,
        ]);
    }

    public function down(): void
    {
        DB::table('product_services')->where('id', 'website-design-development')->update([
            'is_active' => false,
        ]);
    }
};
