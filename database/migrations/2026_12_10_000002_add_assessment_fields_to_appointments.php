<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Structured Instant Case Assessment fields on appointments:
     * phone + preferred date (previously collected but silently dropped)
     * and the three wizard answers with their free-text "Other" companions.
     */
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            if (!Schema::hasColumn('appointments', 'phone')) {
                $table->string('phone')->nullable();
            }
            if (!Schema::hasColumn('appointments', 'appointment_date')) {
                $table->dateTime('appointment_date')->nullable();
            }
            if (!Schema::hasColumn('appointments', 'service_type')) {
                $table->string('service_type')->nullable();
            }
            if (!Schema::hasColumn('appointments', 'service_type_other')) {
                $table->string('service_type_other')->nullable();
            }
            if (!Schema::hasColumn('appointments', 'amount_bracket')) {
                $table->string('amount_bracket')->nullable();
            }
            if (!Schema::hasColumn('appointments', 'amount_bracket_other')) {
                $table->string('amount_bracket_other')->nullable();
            }
            if (!Schema::hasColumn('appointments', 'urgency')) {
                $table->string('urgency')->nullable();
            }
            if (!Schema::hasColumn('appointments', 'urgency_other')) {
                $table->string('urgency_other')->nullable();
            }
        });

        // description was VARCHAR(255); the assessment notes block needs TEXT.
        try {
            DB::statement('ALTER TABLE appointments MODIFY description TEXT NULL');
        } catch (\Throwable $e) {
            // Non-fatal: older rows still work with VARCHAR(255).
        }
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $columns = [
                'phone', 'appointment_date', 'service_type', 'service_type_other',
                'amount_bracket', 'amount_bracket_other', 'urgency', 'urgency_other',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('appointments', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
