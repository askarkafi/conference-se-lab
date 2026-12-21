<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('registration_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->unsignedInteger('capacity');
            $table->unsignedBigInteger('amount');
            $table->unsignedSmallInteger('reservation_minutes');
            $table->dateTime('opens_at');
            $table->dateTime('closes_at');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('created_at');
            $table->unique(['conference_id','version']);
            $table->unique(['conference_id','id']);
        });
        Schema::create('registrations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('policy_id');
            $table->string('state',16);
            $table->uuid('request_key');
            $table->unsignedBigInteger('active_user')->nullable()->storedAs("case when state in ('pending','confirmed') then user_id else null end");
            $table->dateTime('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['conference_id','user_id','request_key']);
            $table->unique(['conference_id','active_user']);
            $table->unique(['conference_id','id']);
            $table->foreign(['conference_id','policy_id'])->references(['conference_id','id'])->on('registration_policies')->restrictOnDelete();
        });
        Schema::create('registration_payment_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('registration_id')->unique();
            $table->uuid('reference')->unique();
            $table->unsignedBigInteger('amount');
            $table->dateTime('expires_at');
            $table->dateTime('created_at');
            $table->unique(['conference_id','id']);
            $table->foreign(['conference_id','registration_id'],'reg_attempt_scope_fk')->references(['conference_id','id'])->on('registrations')->restrictOnDelete();
        });
        Schema::create('registration_payments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('conference_id');
            $table->unsignedBigInteger('attempt_id')->unique();
            $table->uuid('provider_reference')->unique();
            $table->unsignedBigInteger('amount');
            $table->string('state',16);
            $table->dateTime('received_at');
            $table->unique(['conference_id','id']);
            $table->foreign(['conference_id','attempt_id'],'reg_payment_scope_fk')->references(['conference_id','id'])->on('registration_payment_attempts')->restrictOnDelete();
        });
        Schema::create('registration_receipts', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('conference_id'); $table->unsignedBigInteger('payment_id')->unique();
            $table->uuid('number')->unique(); $table->dateTime('created_at');
            $table->foreign(['conference_id','payment_id'])->references(['conference_id','id'])->on('registration_payments')->restrictOnDelete();
        });
        Schema::create('registration_financial_reviews', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('conference_id'); $table->unsignedBigInteger('registration_id');
            $table->string('reason',32); $table->dateTime('created_at');
            $table->unique(['registration_id','reason']);
            $table->foreign(['conference_id','registration_id'],'reg_review_scope_fk')->references(['conference_id','id'])->on('registrations')->restrictOnDelete();
        });
        Schema::create('registration_events', function (Blueprint $table): void {
            $table->id(); $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('operation',32); $table->dateTime('created_at');
        });
    }
    public function down(): void
    {
        if (DB::table('registrations')->exists() || DB::table('registration_payments')->exists()) {
            throw new LogicException('Preserve registration and payment history before rollback.');
        }
        foreach (['registration_events','registration_financial_reviews','registration_receipts','registration_payments','registration_payment_attempts','registrations','registration_policies'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
