<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('organization_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('title', 255);
            $table->string('timezone', 64);
            $table->enum('status', ['draft'])->default('draft');
            $table->uuid('creation_key');
            $table->char('creation_fingerprint', 64);
            $table->timestamps();
            $table->unique(['organization_id', 'created_by', 'creation_key'], 'conferences_creation_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conferences');
    }
};
