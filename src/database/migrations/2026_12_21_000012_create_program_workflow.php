<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_venues', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->unique(['conference_id', 'name']);
            $table->unique(['conference_id', 'id']);
        });
        Schema::create('program_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('venue_id');
            $table->string('title', 180);
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unique(['conference_id', 'id']);
            $table->index(['conference_id', 'venue_id', 'starts_at'], 'program_venue_time');
            $table->foreign(['conference_id', 'venue_id'], 'program_venue_scope')->references(['conference_id', 'id'])->on('program_venues')->restrictOnDelete();
        });
        Schema::create('program_presentations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('session_id');
            $table->unsignedBigInteger('paper_id');
            $table->foreignId('presenter_id')->constrained('users')->restrictOnDelete();
            $table->unique(['conference_id', 'paper_id']);
            $table->index(['conference_id', 'presenter_id']);
            $table->foreign(['conference_id', 'session_id'], 'program_session_scope')->references(['conference_id', 'id'])->on('program_sessions')->restrictOnDelete();
            $table->foreign(['conference_id', 'paper_id'], 'program_paper_scope')->references(['conference_id', 'id'])->on('papers')->restrictOnDelete();
        });
        Schema::create('program_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->json('recipient_ids');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('published_at');
            $table->unique(['conference_id', 'version']);
            $table->unique(['conference_id', 'id']);
        });
        Schema::create('program_notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('publication_id');
            $table->unsignedInteger('version');
            $table->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $table->string('state', 16)->default('queued');
            $table->dateTime('created_at');
            $table->dateTime('delivered_at')->nullable();
            $table->unique(['publication_id', 'recipient_id']);
            $table->foreign(['conference_id', 'publication_id'], 'program_notice_scope')->references(['conference_id', 'id'])->on('program_publications')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('program_venues')->exists() || DB::table('program_publications')->exists()) {
            throw new LogicException('Back up scientific program records before rolling back.');
        }
        Schema::dropIfExists('program_notifications');
        Schema::dropIfExists('program_publications');
        Schema::dropIfExists('program_presentations');
        Schema::dropIfExists('program_sessions');
        Schema::dropIfExists('program_venues');
    }
};
