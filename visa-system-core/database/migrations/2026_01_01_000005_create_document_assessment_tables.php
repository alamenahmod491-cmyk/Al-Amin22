<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('client_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $t->foreignId('document_type_id')->constrained();
            $t->unsignedBigInteger('current_version_id')->nullable();
            $t->string('verification_status')->default('pending')->index();
            $t->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $t->date('expires_on')->nullable();
            $t->timestamps();
        });
        Schema::create('document_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_document_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version_no');
            $t->string('disk_path');
            $t->string('original_name');
            $t->string('mime', 100);
            $t->unsignedBigInteger('size_bytes');
            $t->string('sha256', 64);
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('ai_extracted')->nullable();
            $t->timestamps();
            $t->unique(['client_document_id', 'version_no']);
        });
        Schema::table('client_documents', function (Blueprint $t) {
            $t->foreign('current_version_id')->references('id')->on('document_versions')->nullOnDelete();
        });
        Schema::create('assessments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained();
            $t->foreignId('case_id')->nullable()->constrained('cases')->nullOnDelete();
            $t->string('type'); // student|visit
            $t->string('status')->default('completed');
            $t->boolean('published')->default(false); // visible to client/agency once staff publishes
            $t->foreignId('requested_by')->constrained('users');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->json('input_snapshot');
            $t->json('preferences')->nullable();
            $t->string('engine_version', 20);
            $t->foreignId('parent_assessment_id')->nullable()->constrained('assessments')->nullOnDelete();
            $t->text('consultant_notes')->nullable();
            $t->timestamps();
            $t->index(['client_id', 'type']);
        });
        Schema::create('assessment_rule_snapshots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('requirement_version_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('version_no');
            $t->string('scope_type');
            $t->unsignedBigInteger('scope_id');
            $t->json('rules');
            $t->json('required_documents')->nullable();
            $t->string('source_url', 1000)->nullable();
            $t->timestamp('last_verified_at')->nullable();
            $t->string('verification_status')->nullable();
            $t->timestamps();
        });
        Schema::create('assessment_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('assessment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('country_id')->nullable()->constrained();
            $t->foreignId('institution_id')->nullable()->constrained();
            $t->foreignId('program_id')->nullable()->constrained();
            $t->foreignId('intake_id')->nullable()->constrained();
            $t->string('overall_status')->index();
            $t->json('checks');
            $t->json('missing_info')->nullable();
            $t->json('missing_documents')->nullable();
            $t->json('alerts')->nullable();
            $t->string('financial_feasibility')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('ai_suggestions', function (Blueprint $t) {
            $t->id();
            $t->nullableMorphs('target');
            $t->string('kind');
            $t->json('payload');
            $t->string('status')->default('pending');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('ai_suggestions');
        Schema::dropIfExists('assessment_results');
        Schema::dropIfExists('assessment_rule_snapshots');
        Schema::dropIfExists('assessments');
        Schema::table('client_documents', fn (Blueprint $t) => $t->dropForeign(['current_version_id']));
        Schema::dropIfExists('document_versions');
        Schema::dropIfExists('client_documents');
    }
};
