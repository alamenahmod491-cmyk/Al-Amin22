<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $t) {
            $t->id();
            $t->char('iso2', 2)->unique();
            $t->string('name');
            $t->boolean('is_destination')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('institutions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('country_id')->constrained();
            $t->string('name');
            $t->string('city')->nullable();
            $t->string('website')->nullable();
            $t->string('type')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['country_id', 'name']);
        });
        Schema::create('programs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institution_id')->constrained();
            $t->string('name');
            $t->string('level')->index(); // diploma|bachelor|master|phd
            $t->string('field')->nullable()->index();
            $t->unsignedSmallInteger('duration_months')->nullable();
            $t->decimal('tuition_amount', 14, 2)->nullable();
            $t->char('tuition_currency', 3)->nullable();
            $t->decimal('application_fee', 14, 2)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['institution_id', 'name', 'level']);
        });
        Schema::create('intakes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->string('term');
            $t->date('start_date')->nullable();
            $t->date('application_deadline')->nullable()->index();
            $t->string('status')->default('open');
            $t->timestamps();
            $t->unique(['program_id', 'term']);
        });
        Schema::create('scholarships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('institution_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->decimal('amount', 14, 2)->nullable();
            $t->json('criteria')->nullable();
            $t->timestamps();
        });
        Schema::create('visa_categories', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::create('document_types', function (Blueprint $t) {
            $t->id();
            $t->string('code')->unique();
            $t->string('name');
            $t->string('category')->nullable();
            $t->boolean('requires_expiry')->default(false);
            $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['document_types','visa_categories','scholarships','intakes','programs','institutions','countries'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
