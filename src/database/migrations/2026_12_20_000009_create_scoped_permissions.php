<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conference_permissions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('permission', 32);
            $table->dateTime('revoked_at')->nullable();
            $table->unique(['conference_id','user_id','permission']);
        });
        Schema::create('identity_audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('operation', 48);
            $table->string('result', 16);
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->dateTime('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_audit_events');
        Schema::dropIfExists('conference_permissions');
    }
};
