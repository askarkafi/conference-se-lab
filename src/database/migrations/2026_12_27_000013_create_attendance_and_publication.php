<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('check_ins', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('registration_id')->unique();
            $table->foreignId('recorded_by')->constrained('users');
            $table->timestamp('created_at');
            $table->unique(['conference_id', 'id']);
            $table->foreign(['conference_id', 'registration_id'])
                ->references(['conference_id', 'id'])->on('registrations');
        });
        Schema::create('attendance_certificates', function (Blueprint $table): void {
            $table->id();
            $table->uuid('reference')->unique();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('check_in_id');
            $table->foreignId('user_id')->constrained('users');
            $table->string('recipient');
            $table->string('conference_title');
            $table->foreignId('issued_by')->constrained('users');
            $table->timestamp('created_at');
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users');
            $table->string('reason', 300)->nullable();
            $table->unsignedBigInteger('active_user')->nullable()
                ->storedAs('IF(revoked_at IS NULL, user_id, NULL)');
            $table->unique(['conference_id', 'active_user']);
            $table->foreign(['conference_id', 'check_in_id'])->references(['conference_id', 'id'])->on('check_ins');
        });
        Schema::create('publication_consents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('final_version_id')->unique()->constrained('final_paper_versions');
            $table->foreignId('author_id')->constrained('users');
            $table->boolean('include_names');
            $table->timestamp('granted_at');
            $table->timestamp('revoked_at')->nullable();
        });
        Schema::create('publication_exports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained();
            $table->foreignId('actor_id')->constrained('users');
            $table->unsignedInteger('paper_count');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        $tables = ['publication_exports', 'publication_consents', 'attendance_certificates', 'check_ins'];
        foreach ($tables as $table) {
            if (DB::table($table)->exists()) {
                throw new LogicException('Preserve extension records before rollback.');
            }
        }
        foreach ($tables as $table) {
            Schema::drop($table);
        }
    }
};
