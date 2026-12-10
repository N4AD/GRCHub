<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('employee')->index();
            $table->string('department')->default('General');
            $table->boolean('can_be_assigned')->default(false);
        });
        Schema::create('policy_documents', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('code', 40)->unique();
            $table->string('title');
            $table->string('version', 30);
            $table->string('category', 30);
            $table->text('summary');
            $table->text('risk');
            $table->text('control');
            $table->json('sections');
            $table->date('published_at');
            $table->timestamps();
        });
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('code', 60)->unique();
            $table->string('title', 140);
            $table->text('description');
            $table->string('category', 30)->index();
            $table->string('priority', 20)->index();
            $table->string('status', 20)->default('new')->index();
            $table->foreignId('reporter_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->date('incident_date');
            $table->string('location', 250)->nullable();
            $table->date('due_date')->nullable()->index();
            $table->foreignId('policy_document_id')->nullable()->constrained()->nullOnDelete();
            $table->text('resolution')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->index(['reporter_id', 'created_at']);
        });
        Schema::create('report_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->text('body');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
        });
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('original_name', 220);
            $table->string('path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });
        Schema::create('report_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action', 100);
            $table->text('detail');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('report_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 100);
            $table->text('detail');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
            $table->index('created_at');
        });
        Schema::create('policy_acknowledgments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('policy_document_id')->constrained()->cascadeOnDelete();
            $table->string('version', 30);
            $table->timestamp('acknowledged_at');
            $table->unique(['user_id', 'policy_document_id', 'version'], 'policy_ack_unique');
        });
    }

    public function down(): void
    {
        foreach (['policy_acknowledgments', 'audit_logs', 'report_activities', 'attachments', 'report_comments', 'reports', 'policy_documents'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'department', 'can_be_assigned']);
        });
    }
};
