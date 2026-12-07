<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('institutions', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('teacher_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('external_teacher_id', 40);
            $table->timestampTz('verified_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestamps();
            $table->unique(['institution_id', 'external_teacher_id']);
        });

        Schema::create('roster_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('teacher_link_id')->constrained()->restrictOnDelete();
            $table->string('course_offering_id', 40);
            $table->string('teacher_assignment_id', 40);
            $table->string('operation_key', 100);
            $table->timestampTz('roster_generated_at', 6);
            $table->json('assignment_context');
            $table->json('offering_context');
            $table->timestamps();
            $table->unique(['teacher_link_id', 'operation_key']);
        });

        Schema::create('roster_snapshot_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('roster_snapshot_id')->constrained()->cascadeOnDelete();
            $table->string('student_id', 40);
            $table->string('enrollment_id', 40);
            $table->text('enrollment_no')->nullable();
            $table->string('enrollment_status', 40);
            $table->json('source_data');
            $table->unique(['roster_snapshot_id', 'student_id'], 'snapshot_student_unique');
            $table->unique(['roster_snapshot_id', 'enrollment_id'], 'snapshot_enrollment_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roster_snapshot_entries');
        Schema::dropIfExists('roster_snapshots');
        Schema::dropIfExists('teacher_links');
        Schema::dropIfExists('institutions');
    }
};
