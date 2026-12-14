<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conference_tracks', function (Blueprint $table): void {
            $table->unique(['conference_id', 'id'], 'tracks_conference_id_unique');
        });
        Schema::create('conference_scientific_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('track_id')->nullable();
            $table->unsignedBigInteger('scope_key')->storedAs('coalesce(track_id, 0)');
            $table->dateTime('revoked_at')->nullable();
            $table->unique(['conference_id', 'user_id', 'scope_key'], 'scientific_scope_unique');
            $table->foreign(['conference_id', 'track_id'], 'scientific_track_scope_fk')
                ->references(['conference_id', 'id'])->on('conference_tracks')->restrictOnDelete();
        });
        Schema::create('papers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('track_id');
            $table->foreignId('corresponding_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 32);
            $table->uuid('request_key');
            $table->char('request_fingerprint', 64);
            $table->dateTime('withdrawn_at')->nullable();
            $table->timestamps();
            $table->unique(['conference_id', 'id'], 'papers_conference_id_unique');
            $table->unique(['conference_id', 'corresponding_id', 'request_key'], 'papers_create_unique');
            $table->foreign(['conference_id', 'track_id'], 'paper_track_scope_fk')
                ->references(['conference_id', 'id'])->on('conference_tracks')->restrictOnDelete();
        });
        Schema::create('paper_authors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paper_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('name', 160);
            $table->unique(['paper_id', 'position']);
        });
        Schema::create('paper_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('paper_id');
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('policy_version_id');
            $table->unsignedInteger('number');
            $table->uuid('request_key');
            $table->char('request_fingerprint', 64);
            $table->string('title');
            $table->text('abstract');
            $table->string('private_path')->unique();
            $table->unsignedInteger('bytes');
            $table->char('file_sha256', 64);
            $table->json('metadata_flags');
            $table->dateTime('anonymous_confirmed_at');
            $table->timestamps();
            $table->unique(['paper_id', 'number']);
            $table->unique(['paper_id', 'request_key']);
            $table->unique(['paper_id', 'id'], 'paper_versions_paper_id_unique');
            $table->foreign(['conference_id', 'paper_id'], 'paper_version_paper_scope_fk')
                ->references(['conference_id', 'id'])->on('papers')->restrictOnDelete();
            $table->foreign(['conference_id', 'policy_version_id'], 'paper_version_policy_scope_fk')
                ->references(['conference_id', 'id'])->on('conference_policy_versions')->restrictOnDelete();
        });
        Schema::create('paper_screenings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('paper_id');
            $table->unsignedBigInteger('version_id');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('outcome', 20);
            $table->string('reason', 500)->nullable();
            $table->dateTime('created_at');
            $table->foreign(['paper_id', 'version_id'], 'screening_version_scope_fk')
                ->references(['paper_id', 'id'])->on('paper_versions')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('papers')->exists() || DB::table('conference_scientific_roles')->exists()) {
            throw new LogicException('Back up manuscripts, the private disk and scientific access grants before rolling back.');
        }
        Schema::dropIfExists('paper_screenings');
        Schema::dropIfExists('paper_versions');
        Schema::dropIfExists('paper_authors');
        Schema::dropIfExists('papers');
        Schema::dropIfExists('conference_scientific_roles');
        Schema::table('conference_tracks', fn (Blueprint $table) => $table->dropUnique('tracks_conference_id_unique'));
    }
};
