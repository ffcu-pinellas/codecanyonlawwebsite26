<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend it_equipment with shipping tracking & pre-hire applicant assignment
        if (Schema::hasTable('it_equipment')) {
            Schema::table('it_equipment', function (Blueprint $table) {
                if (!Schema::hasColumn('it_equipment', 'applicant_id')) {
                    $table->unsignedBigInteger('applicant_id')->nullable()->after('assigned_to');
                }
                if (!Schema::hasColumn('it_equipment', 'tracking_number')) {
                    $table->string('tracking_number', 150)->nullable()->after('serial_number');
                }
                if (!Schema::hasColumn('it_equipment', 'carrier')) {
                    $table->string('carrier', 100)->nullable()->after('tracking_number');
                }
                if (!Schema::hasColumn('it_equipment', 'expected_delivery_at')) {
                    $table->date('expected_delivery_at')->nullable()->after('carrier');
                }
            });

            // Relax ENUM status column to VARCHAR so all statuses including 'preparing' work seamlessly
            try {
                DB::statement("ALTER TABLE `it_equipment` MODIFY `status` VARCHAR(40) NOT NULL DEFAULT 'available'");
            } catch (\Throwable $e) {}
        }

        // 2. Work Group Chat Messages
        if (!Schema::hasTable('work_group_messages')) {
            Schema::create('work_group_messages', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('work_group_id')->index();
                $table->unsignedBigInteger('user_id')->index();
                $table->text('message')->nullable();
                $table->string('file')->nullable();
                $table->string('file_name')->nullable();
                $table->timestamps();
            });
        }

        // 3. Employment & Offer Letters (with E-Sign)
        if (!Schema::hasTable('employment_letters')) {
            Schema::create('employment_letters', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('applicant_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->unsignedBigInteger('template_id')->nullable();
                $table->string('title');
                $table->longText('body');
                $table->string('status', 30)->default('draft')->index(); // draft, sent, signed, declined
                $table->longText('signature_data')->nullable();
                $table->string('signed_name')->nullable();
                $table->string('signed_ip', 64)->nullable();
                $table->timestamp('signed_at')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // 4. Server-side Resumable Interview Drafts
        if (!Schema::hasTable('interview_drafts')) {
            Schema::create('interview_drafts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('applicant_id')->index();
                $table->unsignedBigInteger('interview_id')->index();
                $table->json('answers')->nullable();
                $table->unsignedInteger('current_index')->default(0);
                $table->unsignedInteger('tab_switches')->default(0);
                $table->timestamps();
                $table->unique(['applicant_id', 'interview_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('interview_drafts');
        Schema::dropIfExists('employment_letters');
        Schema::dropIfExists('work_group_messages');
    }
};
