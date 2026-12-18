<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conference_policy_versions', function (Blueprint $table): void {
            $table->unsignedSmallInteger('conflict_months')->default(36);
        });
        Schema::create('conference_reviewers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('capacity');
            $table->dateTime('revoked_at')->nullable();
            $table->unique(['conference_id', 'user_id']);
            $table->unique(['conference_id', 'id']);
        });
        Schema::create('review_conflicts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('paper_id');
            $table->unsignedBigInteger('reviewer_id');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('outcome', 16);
            $table->string('reason', 1000);
            $table->boolean('identity_checked');
            $table->boolean('affiliation_checked');
            $table->boolean('collaboration_checked');
            $table->unsignedSmallInteger('months');
            $table->date('last_collaboration')->nullable();
            $table->string('affiliation_relation', 16)->default('unknown');
            $table->string('identity_relation', 16)->default('unknown');
            $table->string('collaboration_relation', 16)->default('unknown');
            $table->dateTime('created_at');
            $table->foreign(['conference_id', 'paper_id'])->references(['conference_id', 'id'])->on('papers')->restrictOnDelete();
            $table->foreign(['conference_id', 'reviewer_id'])->references(['conference_id', 'id'])->on('conference_reviewers')->restrictOnDelete();
        });
        Schema::create('review_assignments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('paper_id');
            $table->unsignedBigInteger('version_id');
            $table->unsignedBigInteger('reviewer_id');
            $table->string('state', 16);
            $table->dateTime('expires_at');
            $table->dateTime('accepted_at')->nullable();
            $table->unsignedBigInteger('active_reviewer')->nullable()->storedAs("case when state in ('invited','accepted','submitted','suspended') then reviewer_id else null end");
            $table->unique(['paper_id', 'active_reviewer']);
            $table->unique(['conference_id', 'id']);
            $table->foreign(['conference_id', 'paper_id'])->references(['conference_id', 'id'])->on('papers')->restrictOnDelete();
            $table->foreign(['paper_id', 'version_id'])->references(['paper_id', 'id'])->on('paper_versions')->restrictOnDelete();
            $table->foreign(['conference_id', 'reviewer_id'])->references(['conference_id', 'id'])->on('conference_reviewers')->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('assignment_id');
            $table->unsignedBigInteger('policy_version_id');
            $table->unsignedTinyInteger('quality');
            $table->unsignedTinyInteger('originality');
            $table->text('comment');
            $table->dateTime('submitted_at');
            $table->unique('assignment_id');
            $table->foreign(['conference_id', 'assignment_id'])->references(['conference_id', 'id'])->on('review_assignments')->restrictOnDelete();
            $table->foreign(['conference_id', 'policy_version_id'])->references(['conference_id', 'id'])->on('conference_policy_versions')->restrictOnDelete();
        });
        Schema::create('review_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('assignment_id')->nullable();
            $table->string('operation', 32);
            $table->string('reason', 1000)->nullable();
            $table->dateTime('created_at');
            $table->foreign(['conference_id', 'assignment_id'])->references(['conference_id', 'id'])->on('review_assignments')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('review_assignments')->exists() || DB::table('review_conflicts')->exists() || DB::table('conference_reviewers')->exists()) {
            throw new LogicException('Back up scientific review records before rollback.');
        }
        foreach (['review_events', 'reviews', 'review_assignments', 'review_conflicts', 'conference_reviewers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('conference_policy_versions', fn (Blueprint $table) => $table->dropColumn('conflict_months'));
    }
};
