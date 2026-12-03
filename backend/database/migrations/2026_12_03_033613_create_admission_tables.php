<?php

use App\Models\AdmissionInstitution;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Public university admission: universities and clusters (one shared test for many universities), their units, the
     * universities in each cluster, and admission questions linked to a unit (with the session of a previous paper).
     * The 2026-27 list in seeders/data/admission.json is loaded at once.
     */
    public function up(): void
    {
        Schema::create('admission_institutions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name_en');
            $table->string('name_bn');
            $table->string('short_en', 30)->nullable();
            $table->string('short_bn', 30)->nullable();
            $table->string('admission_type', 20)->default('own_test');
            $table->string('official_url')->nullable();
            $table->unsignedInteger('total_seats')->nullable();
            $table->string('application_note')->nullable();
            $table->text('note')->nullable();
            $table->json('sources')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('admission_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_institution_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('short', 10)->nullable();
            $table->string('name_en');
            $table->string('name_bn');
            $table->text('covers')->nullable();
            $table->json('usual_groups')->nullable();
            $table->string('groups_status', 20)->default('verify');
            $table->date('exam_date')->nullable();
            $table->string('date_status', 20)->default('verify');
            $table->text('note')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['admission_institution_id', 'code']);
        });

        Schema::create('admission_cluster_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admission_institution_id')->constrained()->cascadeOnDelete();
            $table->string('name_en');
            $table->string('name_bn');
            $table->unsignedInteger('seats')->nullable();
            $table->string('seats_note')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::table('questions', function (Blueprint $table) {
            $table->foreignId('admission_unit_id')->nullable()->after('exam_id')->constrained()->nullOnDelete();
            // The admission session a previous-paper question comes from, e.g. "2025-26"; empty for practice questions.
            $table->string('admission_session', 9)->nullable()->after('admission_unit_id');
            $table->index(['admission_unit_id', 'admission_session']);
        });

        Schema::table('practice_sessions', function (Blueprint $table) {
            $table->foreignId('admission_unit_id')->nullable()->after('subject_id')->constrained()->nullOnDelete();
        });

        AdmissionInstitution::importFromFile(database_path('seeders/data/admission.json'));

        // Targets saved with the first admission portal's names now use the list's codes.
        $renamed = ['engineering' => 'buet', 'agriculture' => 'agri'];
        $known = AdmissionInstitution::query()->pluck('code')->all();

        foreach (User::query()->whereNotNull('admission')->get(['id', 'admission']) as $user) {
            $admission = $user->admission;
            $targets = collect($admission['targets'] ?? [])->map(fn (string $code): string => $renamed[$code] ?? $code)->filter(fn (string $code): bool => in_array($code, $known, true))->unique()->values()->all();

            if ($targets !== ($admission['targets'] ?? [])) {
                $user->forceFill(['admission' => [...$admission, 'targets' => $targets]])->saveQuietly();
            }
        }
    }

    /**
     * Each step checks first, so a rollback that stopped half-way can simply be run again.
     */
    public function down(): void
    {
        if (Schema::hasColumn('practice_sessions', 'admission_unit_id')) {
            Schema::table('practice_sessions', function (Blueprint $table) {
                $table->dropConstrainedForeignId('admission_unit_id');
            });
        }

        if (Schema::hasColumn('questions', 'admission_unit_id')) {
            // The foreign key goes first: MySQL will not drop an index a foreign key still uses.
            Schema::table('questions', function (Blueprint $table) {
                $table->dropForeign(['admission_unit_id']);
            });
            Schema::table('questions', function (Blueprint $table) {
                $table->dropIndex(['admission_unit_id', 'admission_session']);
                $table->dropColumn(['admission_unit_id', 'admission_session']);
            });
        }

        Schema::dropIfExists('admission_cluster_members');
        Schema::dropIfExists('admission_units');
        Schema::dropIfExists('admission_institutions');
    }
};
