<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('interviews')) {
            Schema::table('interviews', function (Blueprint $table) {
                if (!Schema::hasColumn('interviews', 'stage')) {
                    $table->string('stage')->default('screening')->after('status');
                }
                if (!Schema::hasColumn('interviews', 'reviewer_id')) {
                    $table->unsignedBigInteger('reviewer_id')->nullable()->after('created_by');
                }
            });
        }

        if (Schema::hasTable('interview_submissions')) {
            Schema::table('interview_submissions', function (Blueprint $table) {
                if (!Schema::hasColumn('interview_submissions', 'rubric_scores')) {
                    $table->json('rubric_scores')->nullable()->after('score');
                }
                if (!Schema::hasColumn('interview_submissions', 'reviewer_comments')) {
                    $table->text('reviewer_comments')->nullable()->after('reviewer_notes');
                }
                if (!Schema::hasColumn('interview_submissions', 'pass_fail')) {
                    $table->string('pass_fail')->nullable()->after('reviewer_comments');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('interviews')) {
            Schema::table('interviews', function (Blueprint $table) {
                if (Schema::hasColumn('interviews', 'reviewer_id')) {
                    $table->dropColumn('reviewer_id');
                }
            });
        }
        if (Schema::hasTable('interview_submissions')) {
            Schema::table('interview_submissions', function (Blueprint $table) {
                $cols = array_filter(['rubric_scores', 'reviewer_comments', 'pass_fail'], fn ($c) => Schema::hasColumn('interview_submissions', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
