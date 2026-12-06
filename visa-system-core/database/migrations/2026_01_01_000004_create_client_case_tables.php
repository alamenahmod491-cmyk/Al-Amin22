<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $t) {
            $t->id();
            $t->string('client_code')->unique();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('agency_id')->nullable()->constrained()->nullOnDelete();
            $t->string('full_name');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('nationality')->nullable();
            $t->string('residence_country')->nullable();
            $t->date('dob')->nullable();
            $t->string('address')->nullable();
            $t->unsignedTinyInteger('completion_pct')->default(0);
            $t->timestamps();
            $t->softDeletes();
            $t->index('agency_id');
        });
        Schema::create('client_passports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->text('number'); // encrypted cast
            $t->date('issue_date')->nullable();
            $t->date('expiry_date')->nullable();
            $t->string('issuing_country')->nullable();
            $t->timestamps();
        });
        Schema::create('client_education', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->string('level'); // ssc|hsc|diploma|bachelor|master
            $t->string('institution')->nullable();
            $t->unsignedSmallInteger('graduation_year')->nullable();
            $t->decimal('gpa', 4, 2)->nullable();
            $t->decimal('gpa_scale', 4, 2)->nullable();
            $t->unsignedSmallInteger('study_gap_months')->nullable();
            $t->timestamps();
        });
        Schema::create('client_language_tests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->string('test'); // ielts|pte|toefl|other
            $t->decimal('overall', 5, 1)->nullable();
            $t->decimal('listening', 5, 1)->nullable();
            $t->decimal('reading', 5, 1)->nullable();
            $t->decimal('writing', 5, 1)->nullable();
            $t->decimal('speaking', 5, 1)->nullable();
            $t->date('test_date')->nullable();
            $t->date('expires_on')->nullable();
            $t->timestamps();
        });
        Schema::create('client_employment', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->string('employer');
            $t->string('title')->nullable();
            $t->date('start_date')->nullable();
            $t->date('end_date')->nullable();
            $t->decimal('monthly_income', 14, 2)->nullable();
            $t->char('currency', 3)->nullable();
            $t->timestamps();
        });
        Schema::create('client_finances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->decimal('bank_balance', 14, 2)->nullable();
            $t->decimal('annual_income', 14, 2)->nullable();
            $t->char('currency', 3)->nullable();
            $t->string('sponsor_name')->nullable();
            $t->string('sponsor_relation')->nullable();
            $t->decimal('study_budget', 14, 2)->nullable();
            $t->date('as_of_date')->nullable();
            $t->timestamps();
        });
        Schema::create('client_travel_history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained()->cascadeOnDelete();
            $t->foreignId('country_id')->nullable()->constrained();
            $t->date('from_date')->nullable();
            $t->date('to_date')->nullable();
            $t->string('purpose')->nullable();
            $t->boolean('prior_refusal')->default(false);
            $t->text('refusal_notes')->nullable();
            $t->timestamps();
        });
        Schema::create('cases', function (Blueprint $t) {
            $t->id();
            $t->string('case_code')->unique();
            $t->foreignId('client_id')->constrained();
            $t->foreignId('agency_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assigned_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('destination_country_id')->constrained('countries');
            $t->foreignId('visa_category_id')->constrained();
            $t->string('status')->default('new')->index();
            $t->string('payment_status')->default('unpaid');
            $t->date('follow_up_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['assigned_staff_id', 'status']);
            $t->index('agency_id');
        });
        Schema::create('case_tasks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->string('title');
            $t->dateTime('due_at')->nullable()->index();
            $t->string('status')->default('open');
            $t->string('priority')->default('normal');
            $t->timestamps();
        });
        Schema::create('case_notes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->text('body');
            $t->string('visibility')->default('internal');
            $t->timestamps();
        });
        Schema::create('application_timeline', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $t->string('event_type');
            $t->string('description');
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('occurred_at')->useCurrent();
        });
        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('case_id')->constrained('cases')->cascadeOnDelete();
            $t->decimal('amount', 14, 2);
            $t->char('currency', 3);
            $t->string('method')->nullable();
            $t->string('status')->default('pending');
            $t->string('reference')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        foreach (['payments','application_timeline','case_notes','case_tasks','cases','client_travel_history','client_finances','client_employment','client_language_tests','client_education','client_passports','clients'] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
