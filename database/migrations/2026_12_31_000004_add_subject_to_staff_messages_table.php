<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('staff_messages')) {
            Schema::table('staff_messages', function (Blueprint $table) {
                if (!Schema::hasColumn('staff_messages', 'subject')) {
                    $table->string('subject')->nullable()->after('message');
                }
                if (!Schema::hasColumn('staff_messages', 'department')) {
                    $table->string('department', 32)->default('hr')->after('message');
                }
                if (!Schema::hasColumn('staff_messages', 'read_at')) {
                    $table->timestamp('read_at')->nullable()->after('read');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('staff_messages')) {
            Schema::table('staff_messages', function (Blueprint $table) {
                if (Schema::hasColumn('staff_messages', 'subject')) {
                    $table->dropColumn('subject');
                }
                if (Schema::hasColumn('staff_messages', 'read_at')) {
                    $table->dropColumn('read_at');
                }
            });
        }
    }
};
