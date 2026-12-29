<?php

namespace Database\Seeders;

use App\Models\OfferTemplate;
use Illuminate\Database\Seeder;

class OfferTemplateSeeder extends Seeder
{
    public function run()
    {
        $roles = ['Data Entry Clerk', 'Personal Assistant', 'Marketing Assistant', 'Payroll Assistant', 'Intern'];

        foreach ($roles as $role) {
            OfferTemplate::create([
                'name' => $role . ' - Employment Offer',
                'type' => 'employment',
                'job_role' => $role,
                'body' => "Dear {{name}},\n\nWe are pleased to offer you the position of {{job_role}} at Your CPA Expert.\n\nWork Arrangement: {{work_arrangement}}\nStart Date: {{start_date}}\nCompensation: {{compensation}}\n\nPlease review and sign to accept.\n\nBest regards,\nYour CPA Expert",
            ]);
            OfferTemplate::create([
                'name' => $role . ' - Internship Offer',
                'type' => 'internship',
                'job_role' => $role,
                'body' => "Dear {{name}},\n\nWe are pleased to offer you an internship as {{job_role}} at Your CPA Expert.\n\nWork Arrangement: {{work_arrangement}}\nDuration: {{duration}}\nStipend: {{stipend}}\n\nBest regards,\nYour CPA Expert",
            ]);
        }
    }
}
