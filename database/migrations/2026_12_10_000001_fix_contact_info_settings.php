<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fix contact page seed placeholders (325, Dreem streen Borgona /
     * Saturday: 11am to 3pm / example@mail.com) with the real practice
     * contact details already used in the header/footer and env defaults.
     * Also fills general_settings company_* fields (admin-editable) so the
     * helpers have a single source of truth.
     */
    public function up(): void
    {
        if (Schema::hasTable('general_settings')) {
            $row = DB::table('general_settings')->orderBy('id')->first();
            if ($row) {
                $fill = [
                    'company_address' => '582 Professional Way, Financial District, DC',
                    'company_phone' => '(216) 230-1837',
                    'company_email' => 'support@yourlegalandcpaexpert.store',
                    'whatsapp_number' => '+12162301837',
                ];
                $updates = [];
                foreach ($fill as $column => $value) {
                    if (Schema::hasColumn('general_settings', $column) && empty($row->{$column})) {
                        $updates[$column] = $value;
                    }
                }
                if (!empty($updates)) {
                    DB::table('general_settings')->where('id', $row->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('page_section_settings') && Schema::hasTable('page_settings')) {
            $pageId = DB::table('page_settings')->where('name', 'contact')->value('id');
            if ($pageId) {
                $sections = [
                    'contact_info' => [
                        'line_one' => '582 Professional Way, Financial District, DC',
                        'line_two' => '(216) 230-1837',
                    ],
                    'business_hour' => [
                        'line_one' => 'Monday – Friday: 9:00 AM – 6:00 PM',
                        'line_two' => 'Saturday – Sunday: By Appointment',
                    ],
                    'email' => [
                        'line_one' => 'support@yourlegalandcpaexpert.store',
                        'line_two' => '(216) 230-1837',
                    ],
                ];
                foreach ($sections as $name => $lines) {
                    DB::table('page_section_settings')
                        ->where('page_id', $pageId)
                        ->where('name', $name)
                        ->update($lines + ['updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        // Data correction only; intentionally not reversible.
    }
};
