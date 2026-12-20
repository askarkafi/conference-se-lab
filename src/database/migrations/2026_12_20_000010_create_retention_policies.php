<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conference_retention_policies', function (Blueprint $table): void {
            $table->id(); $table->foreignId('conference_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('version'); $table->unsignedSmallInteger('content_days')->default(180);
            $table->unsignedSmallInteger('audit_days')->default(365); $table->unsignedSmallInteger('backup_days')->default(30);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete(); $table->dateTime('created_at');
            $table->unique(['conference_id','version']);
        });
        foreach (['paper_versions','final_paper_versions','reviews','review_comment_publications','author_review_responses'] as $name) {
            Schema::table($name,fn(Blueprint $table)=>$table->dateTime('content_deleted_at')->nullable());
        }
    }
    public function down(): void
    {
        foreach (['paper_versions','final_paper_versions','reviews','review_comment_publications','author_review_responses'] as $name) {
            Schema::table($name,fn(Blueprint $table)=>$table->dropColumn('content_deleted_at'));
        }
        Schema::dropIfExists('conference_retention_policies');
    }
};
