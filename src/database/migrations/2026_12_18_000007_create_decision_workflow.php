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
            $table->unsignedSmallInteger('minimum_reviews')->default(2);
        });
        Schema::create('scientific_decisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('paper_id')->unique();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->unsignedBigInteger('policy_version_id');
            $table->string('outcome', 16);
            $table->text('reason');
            $table->timestamps();
            $table->unique(['conference_id','id']);
            $table->foreign(['conference_id','paper_id'])->references(['conference_id','id'])->on('papers')->restrictOnDelete();
            $table->foreign(['conference_id','policy_version_id'])->references(['conference_id','id'])->on('conference_policy_versions')->restrictOnDelete();
        });
        Schema::create('decision_publications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('decision_id');
            $table->unsignedInteger('version');
            $table->unsignedBigInteger('policy_version_id');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('outcome', 16);
            $table->text('reason');
            $table->unsignedInteger('valid_reviews');
            $table->dateTime('published_at');
            $table->unique(['decision_id','version']);
            $table->unique(['conference_id','id']);
            $table->foreign(['conference_id','decision_id'])->references(['conference_id','id'])->on('scientific_decisions')->restrictOnDelete();
            $table->foreign(['conference_id','policy_version_id'])->references(['conference_id','id'])->on('conference_policy_versions')->restrictOnDelete();
        });
        Schema::create('decision_events', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('decision_id');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('operation',32);
            $table->dateTime('created_at');
            $table->foreign(['conference_id','decision_id'])->references(['conference_id','id'])->on('scientific_decisions')->restrictOnDelete();
        });
        Schema::create('decision_notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('publication_id')->unique();
            $table->foreignId('recipient_id')->constrained('users')->restrictOnDelete();
            $table->string('state',16)->default('queued');
            $table->unsignedInteger('attempts')->default(0);
            $table->dateTime('delivered_at')->nullable();
            $table->timestamps();
            $table->foreign(['conference_id','publication_id'])->references(['conference_id','id'])->on('decision_publications')->restrictOnDelete();
        });
        Schema::create('final_paper_versions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('paper_id');
            $table->unsignedBigInteger('policy_version_id');
            $table->unsignedInteger('number');
            $table->uuid('request_key');
            $table->char('file_sha256',64);
            $table->unsignedInteger('bytes');
            $table->string('private_path')->unique();
            $table->timestamps();
            $table->unique(['paper_id','number']);
            $table->unique(['paper_id','request_key']);
            $table->foreign(['conference_id','paper_id'])->references(['conference_id','id'])->on('papers')->restrictOnDelete();
            $table->foreign(['conference_id','policy_version_id'])->references(['conference_id','id'])->on('conference_policy_versions')->restrictOnDelete();
        });
        Schema::create('review_comment_publications', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('conference_id'); $table->unsignedBigInteger('paper_id');
            $table->unsignedBigInteger('assignment_id')->unique(); $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->text('comment'); $table->dateTime('published_at');
            $table->foreign(['conference_id','paper_id'])->references(['conference_id','id'])->on('papers')->restrictOnDelete();
            $table->foreign(['conference_id','assignment_id'])->references(['conference_id','id'])->on('review_assignments')->restrictOnDelete();
        });
        Schema::create('author_review_responses', function (Blueprint $table): void {
            $table->id(); $table->foreignId('publication_id')->constrained('review_comment_publications')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete(); $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('policy_version_id'); $table->text('response'); $table->timestamps();
            $table->unique('publication_id');
            $table->foreign(['conference_id','policy_version_id'])->references(['conference_id','id'])->on('conference_policy_versions')->restrictOnDelete();
        });
        Schema::create('paper_withdrawal_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('paper_id')->unique();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('state',16)->default('pending');
            $table->dateTime('created_at');
            $table->foreign(['conference_id','paper_id'])->references(['conference_id','id'])->on('papers')->restrictOnDelete();
        });
        if (! Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table): void {
                $table->bigIncrements('id'); $table->string('queue')->index(); $table->longText('payload');
                $table->unsignedTinyInteger('attempts'); $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at'); $table->unsignedInteger('created_at');
            });
        }
        if (! Schema::hasTable('failed_jobs')) {
            Schema::create('failed_jobs', function (Blueprint $table): void {
                $table->id(); $table->string('uuid')->unique(); $table->text('connection'); $table->text('queue');
                $table->longText('payload'); $table->longText('exception'); $table->timestamp('failed_at')->useCurrent();
            });
        }
    }
    public function down(): void
    {
        if (DB::table('scientific_decisions')->exists() || DB::table('final_paper_versions')->exists() || DB::table('paper_withdrawal_requests')->exists()) {
            throw new LogicException('Preserve decision, final file and withdrawal history before rollback.');
        }
        foreach (['author_review_responses','review_comment_publications','paper_withdrawal_requests','final_paper_versions','decision_notifications','decision_events','decision_publications','scientific_decisions'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('conference_policy_versions', fn (Blueprint $table) => $table->dropColumn('minimum_reviews'));
    }
};
