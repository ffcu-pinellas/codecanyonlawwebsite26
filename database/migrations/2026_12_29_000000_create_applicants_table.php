<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('position_applied')->nullable();
            $table->string('source')->nullable(); // e.g., "Google Form"
            $table->text('notes')->nullable();
            $table->string('status')->default('under_review');
            // under_review, interview_pending, interview_submitted, in_review,
            // approved, not_selected, on_hold, re_interview_requested

            // Token for status page access
            $table->string('token', 64)->unique()->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->boolean('token_revoked')->default(false);

            // Interview assignment
            $table->unsignedBigInteger('interview_id')->nullable();
            $table->foreign('interview_id')->references('id')->on('interviews')->onDelete('set null');

            // Review/decision
            $table->decimal('score', 5, 2)->nullable();
            $table->text('decision_notes')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->unsignedBigInteger('decided_by')->nullable();
            $table->foreign('decided_by')->references('id')->on('users')->onDelete('set null');

            // Conversion to staff
            $table->unsignedBigInteger('converted_user_id')->nullable();
            $table->foreign('converted_user_id')->references('id')->on('users')->onDelete('set null');

            // Magic link for temp password
            $table->string('magic_token', 64)->unique()->nullable();
            $table->timestamp('magic_token_expires_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicants');
    }
};