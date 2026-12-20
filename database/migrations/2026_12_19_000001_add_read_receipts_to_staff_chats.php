<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('staff_messages', 'read_at')) {
                $table->timestamp('read_at')->nullable()->after('read');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'read_receipts_enabled')) {
                $table->boolean('read_receipts_enabled')->default(true);
            }
        });

        if (!Schema::hasTable('read_receipt_settings')) {
            Schema::create('read_receipt_settings', function (Blueprint $table) {
                $table->unsignedBigInteger('sender_id')->index();
                $table->unsignedBigInteger('recipient_id')->index();
                $table->boolean('enabled')->default(true);
                $table->timestamps();

                $table->unique(['sender_id', 'recipient_id']);
                $table->foreign('sender_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('recipient_id')->references('id')->on('users')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('read_receipt_settings');

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'read_receipts_enabled')) {
                $table->dropColumn('read_receipts_enabled');
            }
        });

        Schema::table('staff_messages', function (Blueprint $table) {
            if (Schema::hasColumn('staff_messages', 'read_at')) {
                $table->dropColumn('read_at');
            }
        });
    }
};