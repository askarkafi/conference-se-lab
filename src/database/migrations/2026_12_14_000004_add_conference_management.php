<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conferences', function (Blueprint $table): void {
            $table->enum('status', ['draft', 'published'])->default('draft')->change();
            $table->text('call_text')->nullable();
            $table->string('contact_email')->nullable();
            $table->dateTime('event_starts_at')->nullable();
            $table->dateTime('event_ends_at')->nullable();
        });

        Schema::create('conference_tracks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->string('title', 120);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('conference_policy_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->json('windows');
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamps();
            $table->unique(['conference_id', 'version']);
            $table->unique(['conference_id', 'id']);
        });

        Schema::create('conference_publications', function (Blueprint $table): void {
            $table->foreignId('conference_id')->primary()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('policy_version_id');
            $table->foreign(['conference_id', 'policy_version_id'], 'publication_conference_policy_fk')
                ->references(['conference_id', 'id'])->on('conference_policy_versions')->restrictOnDelete();
            $table->json('snapshot');
            $table->dateTime('published_at');
        });
    }

    public function down(): void
    {
        if (DB::table('conference_publications')->exists() || DB::table('conference_policy_versions')->exists() ||
            DB::table('conference_tracks')->exists() || DB::table('conferences')
                ->where(fn ($query) => $query->where('status', '<>', 'draft')->orWhereNotNull('call_text')
                    ->orWhereNotNull('contact_email')->orWhereNotNull('event_starts_at')->orWhereNotNull('event_ends_at'))
                ->exists()) {
            throw new LogicException('Back up and migrate conference management data before rolling back.');
        }

        Schema::dropIfExists('conference_publications');
        Schema::dropIfExists('conference_policy_versions');
        Schema::dropIfExists('conference_tracks');
        Schema::table('conferences', function (Blueprint $table): void {
            $table->enum('status', ['draft'])->default('draft')->change();
            $table->dropColumn(['call_text', 'contact_email', 'event_starts_at', 'event_ends_at']);
        });
    }
};
