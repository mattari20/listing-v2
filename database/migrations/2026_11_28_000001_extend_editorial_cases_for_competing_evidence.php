<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('editorial_review_cases', function (Blueprint $table): void {
            $table->foreignUuid('claim_version_id')->nullable()->change();
            $table->string('case_type', 40)->default('claim_proposal');
        });

        Schema::create('editorial_review_case_candidates', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('editorial_review_case_id')->constrained('editorial_review_cases')->restrictOnDelete();
            $table->string('field_key', 120);
            $table->json('candidate_value');
            $table->json('evidence_reference_ids');
            $table->json('provenance');
            $table->string('disposition', 32)->default('pending');
            $table->foreignUuid('proposal_claim_version_id')->nullable()->constrained('claim_versions')->restrictOnDelete();
            $table->foreignUuid('proposal_editorial_case_id')->nullable()->constrained('editorial_review_cases')->restrictOnDelete();
            $table->string('proposal_submitted_by_actor_id', 120)->nullable();
            $table->timestamps();
            $table->index(['editorial_review_case_id', 'disposition']);
        });
    }

    public function down(): void
    {
        if (DB::table('editorial_review_cases')->where('case_type', 'competing_evidence')->exists()) {
            throw new RuntimeException('Competing evidence cases must be resolved or preserved before rollback.');
        }
        Schema::dropIfExists('editorial_review_case_candidates');
        Schema::table('editorial_review_cases', function (Blueprint $table): void {
            $table->dropColumn('case_type');
            $table->uuid('claim_version_id')->nullable(false)->change();
        });
    }
};
