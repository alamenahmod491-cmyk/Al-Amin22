<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('requirements', function (Blueprint $t) {
            $t->id();
            $t->string('scope_type'); // country|institution|program|visa
            $t->unsignedBigInteger('scope_id');
            $t->foreignId('visa_category_id')->nullable()->constrained();
            $t->string('title');
            $t->unsignedBigInteger('current_version_id')->nullable();
            $t->timestamps();
            $t->index(['scope_type', 'scope_id']);
            $t->unique(['scope_type', 'scope_id', 'visa_category_id', 'title'], 'requirements_slot_unique');
        });
        Schema::create('requirement_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('requirement_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version_no');
            $t->string('status')->default('draft')->index(); // draft|in_review|approved|active|superseded|archived|rejected
            // NULL unless active, so a unique index allows exactly one active version per requirement
            $t->boolean('active_flag')->nullable();
            $t->json('rules');
            $t->json('required_documents')->nullable();
            $t->date('effective_date')->nullable();
            $t->string('verification_status')->default('unverified');
            $t->timestamp('last_verified_at')->nullable();
            $t->boolean('ai_generated')->default(false);
            $t->text('change_summary')->nullable();
            $t->foreignId('created_by')->constrained('users');
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->timestamp('approved_at')->nullable();
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->unique(['requirement_id', 'version_no']);
            $t->unique(['requirement_id', 'active_flag'], 'one_active_version');
        });
        Schema::table('requirements', function (Blueprint $t) {
            $t->foreign('current_version_id')->references('id')->on('requirement_versions')->nullOnDelete();
        });
        Schema::create('requirement_sources', function (Blueprint $t) {
            $t->id();
            $t->foreignId('requirement_version_id')->constrained()->cascadeOnDelete();
            $t->string('url', 1000)->nullable();
            $t->string('title')->nullable();
            $t->string('file_path')->nullable();
            $t->timestamp('retrieved_at')->nullable();
            $t->string('content_hash', 64)->nullable();
            $t->timestamps();
        });
        Schema::create('requirement_changes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('requirement_version_id')->constrained()->cascadeOnDelete();
            $t->string('field_path');
            $t->json('old_value')->nullable();
            $t->json('new_value')->nullable();
            $t->string('severity')->default('minor'); // minor|important
            $t->timestamps();
        });
        Schema::create('source_monitors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('requirement_id')->constrained()->cascadeOnDelete();
            $t->string('url', 1000);
            $t->unsignedSmallInteger('check_interval_days')->default(30);
            $t->string('last_hash', 64)->nullable();
            $t->timestamp('last_checked_at')->nullable();
            $t->string('status')->default('ok'); // ok|changed_needs_review|error
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::table('requirements', fn (Blueprint $t) => $t->dropForeign(['current_version_id']));
        foreach (['source_monitors','requirement_changes','requirement_sources','requirement_versions','requirements'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
