<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('email')->unique();
            $table->string('password');
        });
        Schema::create('conferences', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
        });
        Schema::create('memberships', function (Blueprint $table): void {
            $table->foreignId('conference_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->enum('role', ['author', 'reviewer', 'chair']);
            $table->primary(['conference_id', 'user_id']);
        });
        Schema::create('submissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained();
            $table->foreignId('author_id')->constrained('users');
            $table->string('title');
            $table->string('private_path')->nullable();
            $table->unique(['conference_id', 'id']);
        });
        Schema::create('reviews', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('submission_id');
            $table->foreignId('reviewer_id')->constrained('users');
            $table->boolean('valid')->default(true);
            $table->foreign(['conference_id', 'submission_id'])->references(['conference_id', 'id'])->on('submissions');
            $table->unique(['conference_id', 'submission_id', 'reviewer_id']);
        });
        Schema::create('decisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('submission_id');
            $table->enum('outcome', ['accepted', 'rejected']);
            $table->string('internal_reason');
            $table->timestamp('published_at')->nullable();
            $table->foreign(['conference_id', 'submission_id'])->references(['conference_id', 'id'])->on('submissions');
            $table->unique(['conference_id', 'submission_id']);
        });
        Schema::create('audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained();
            $table->foreignId('actor_id')->constrained('users');
            $table->unsignedBigInteger('submission_id');
            $table->string('action', 50);
            $table->timestamp('occurred_at');
        });
    }

    public function down(): void
    {
        foreach (['audit_events', 'decisions', 'reviews', 'submissions', 'memberships', 'conferences', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
