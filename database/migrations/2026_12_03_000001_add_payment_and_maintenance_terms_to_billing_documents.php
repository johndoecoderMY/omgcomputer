<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_documents', function (Blueprint $table): void {
            $table->text('project_proposal')->nullable();
            $table->json('project_payment_methods')->nullable();
            $table->text('project_maintenance_terms')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('billing_documents', function (Blueprint $table): void {
            $table->dropColumn(['project_proposal', 'project_payment_methods', 'project_maintenance_terms']);
        });
    }
};
