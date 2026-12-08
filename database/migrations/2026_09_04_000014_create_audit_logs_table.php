<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->string('auditable_type', 100)->comment('nama model, contoh: App\\Models\\Order');
            $table->unsignedBigInteger('auditable_id');
            $table->enum('aksi', ['create', 'update', 'delete']);
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id'], 'idx_audit_target');
            $table->index('created_at', 'idx_audit_tanggal');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
