<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutional_permission_grants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('permission', 80);
            $table->string('approval_reference', 200);
            $table->timestampTz('granted_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->unique(['institution_id', 'user_id', 'permission'], 'institutional_permission_unique');
        });

        Schema::create('teacher_link_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_link_id')->constrained()->restrictOnDelete();
            $table->foreignId('operator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('external_teacher_id', 40);
            $table->string('operation', 12);
            $table->string('reason', 500);
            $table->string('official_record_reference', 200);
            $table->string('school_confirmation_reference', 200);
            $table->timestampTz('occurred_at');
            $table->unique(['teacher_link_id', 'operation']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_link_audits');
        Schema::dropIfExists('institutional_permission_grants');
    }
};
