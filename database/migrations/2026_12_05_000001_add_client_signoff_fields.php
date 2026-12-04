<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('billing_documents', function (Blueprint $table): void {
            $table->boolean('requires_client_signoff')->default(false);
            $table->string('client_signoff_name', 180)->nullable();
            $table->foreignId('client_signoff_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('client_signoff_at')->nullable();
        });

        Schema::table('project_approvals', function (Blueprint $table): void {
            $table->boolean('requires_signature')->default(false);
            $table->string('signer_name', 180)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('project_approvals', function (Blueprint $table): void {
            $table->dropColumn(['requires_signature', 'signer_name']);
        });

        Schema::table('billing_documents', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('client_signoff_user_id');
            $table->dropColumn([
                'requires_client_signoff',
                'client_signoff_name',
                'client_signoff_at',
            ]);
        });
    }
};
