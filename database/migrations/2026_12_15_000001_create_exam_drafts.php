<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('institution_id')->constrained()->restrictOnDelete();
            $table->string('course');
            $table->string('subject');
            $table->text('instructions')->nullable();
            $table->date('date')->nullable();
            $table->double('duration')->nullable();
            $table->timestamps();
            $table->index(['institution_id', 'owner_id', 'updated_at']);
        });

        Schema::create('draft_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_id')->constrained('exam_drafts')->restrictOnDelete();
            $table->unsignedInteger('position');
            $table->json('content');
            $table->unique(['draft_id', 'position']);
        });

        Schema::create('exam_draft_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draft_id')->constrained('exam_drafts')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('operation');
            $table->timestampTz('created_at');
        });
    }

    public function down(): void
    {
        $tables = ['exam_draft_events', 'draft_items', 'exam_drafts'];
        foreach ($tables as $table) {
            if (DB::table($table)->exists()) {
                throw new RuntimeException('Cannot drop non-empty exam draft tables.');
            }
        }
        foreach ($tables as $table) {
            Schema::drop($table);
        }
    }
};
