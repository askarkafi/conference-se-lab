<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('decision_id')->unique()->constrained();
            $table->foreignId('recipient_id')->constrained('users');
            $table->unsignedInteger('attempts')->default(0);
            $table->boolean('fail_first')->default(false);
            $table->timestamp('delivered_at')->nullable();
        });
        Schema::create('captured_deliveries', function (Blueprint $table): void {
            $table->foreignId('notice_id')->primary()->constrained();
            $table->timestamp('created_at');
        });
        Schema::create('jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['failed_jobs', 'jobs', 'captured_deliveries', 'notices'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
