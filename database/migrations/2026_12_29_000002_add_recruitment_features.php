<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Add enabled_modules and portal_access to users
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'enabled_modules')) {
                $table->json('enabled_modules')->nullable();
            }
            if (!Schema::hasColumn('users', 'portal_access')) {
                $table->boolean('portal_access')->default(true);
            }
        });

        // Work groups
        Schema::create('work_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedBigInteger('supervisor_user_id')->nullable();
            $table->foreign('supervisor_user_id')->references('id')->on('users')->onDelete('set null');
            $table->string('status')->default('active'); // active, archived
            $table->timestamps();
        });

        Schema::create('work_group_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('work_group_id');
            $table->foreign('work_group_id')->references('id')->on('work_groups')->onDelete('cascade');
            $table->unsignedBigInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->string('role')->default('member'); // member, lead
            $table->timestamps();
            $table->unique(['work_group_id', 'user_id']);
        });

        // Interview templates (enhanced)
        Schema::create('interview_templates', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->json('questions'); // [{id, order, question, timeLimitSeconds, rubric}]
            $table->string('role_target')->nullable(); // CPA, Bookkeeper, Tax Preparer, etc.
            $table->string('stage')->default('screening'); // screening, technical, final
            $table->integer('pass_threshold')->default(60); // percentage
            $table->integer('max_attempts')->default(1);
            $table->string('status')->default('active'); // active, archived
            $table->unsignedBigInteger('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users')->onDelete('set null');
            $table->timestamps();
        });

        // Add template_id to interviews table (link)
        Schema::table('interviews', function (Blueprint $table) {
            if (!Schema::hasColumn('interviews', 'template_id')) {
                $table->unsignedBigInteger('template_id')->nullable();
                $table->foreign('template_id')->references('id')->on('interview_templates')->onDelete('set null');
            }
            if (!Schema::hasColumn('interviews', 'stage')) {
                $table->string('stage')->default('screening');
            }
            if (!Schema::hasColumn('interviews', 'max_attempts')) {
                $table->integer('max_attempts')->default(1);
            }
            if (!Schema::hasColumn('interviews', 'attempts_used')) {
                $table->integer('attempts_used')->default(0);
            }
            if (!Schema::hasColumn('interviews', 'resume_token')) {
                $table->string('resume_token', 64)->nullable()->unique();
            }
        });

        // Enhance interview_submissions for rubric scoring
        Schema::table('interview_submissions', function (Blueprint $table) {
            if (!Schema::hasColumn('interview_submissions', 'scores')) {
                $table->json('scores')->nullable(); // [{question_id, score, comment}]
            }
            if (!Schema::hasColumn('interview_submissions', 'pass_fail')) {
                $table->string('pass_fail')->nullable(); // pass, fail
            }
            if (!Schema::hasColumn('interview_submissions', 'ip_address')) {
                $table->string('ip_address')->nullable();
            }
            if (!Schema::hasColumn('interview_submissions', 'user_agent')) {
                $table->text('user_agent')->nullable();
            }
            if (!Schema::hasColumn('interview_submissions', 'tab_switches')) {
                $table->integer('tab_switches')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_group_members');
        Schema::dropIfExists('work_groups');
        Schema::dropIfExists('interview_templates');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['enabled_modules', 'portal_access']);
        });
    }
};