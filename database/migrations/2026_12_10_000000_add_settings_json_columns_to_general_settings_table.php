<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSettingsJsonColumnsToGeneralSettingsTable extends Migration
{
    public function up()
    {
        Schema::table('general_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('general_settings', 'chat_settings')) {
                $table->longText('chat_settings')->nullable();
            }
            if (!Schema::hasColumn('general_settings', 'payment_settings')) {
                $table->longText('payment_settings')->nullable();
            }
            if (!Schema::hasColumn('general_settings', 'kyc_settings')) {
                $table->longText('kyc_settings')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('general_settings', function (Blueprint $table) {
            $table->dropColumn(['chat_settings', 'payment_settings', 'kyc_settings']);
        });
    }
}
