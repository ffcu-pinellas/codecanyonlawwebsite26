<?php

namespace Database\Seeders;

use App\Models\WorkGroup;
use Illuminate\Database\Seeder;

class WorkGroupSeeder extends Seeder
{
    public function run()
    {
        $groups = [
            ['name' => '01 Client Onboarding & Intake', 'description' => 'New client welcome, document collection, engagement letter signing'],
            ['name' => '02 Tax Preparation & Filing', 'description' => 'Individual/corporate tax returns, deductions, credits'],
            ['name' => '03 Bookkeeping & Reconciliation', 'description' => 'Monthly bookkeeping, bank reconciliation, expense categorization'],
            ['name' => '04 Payroll Processing', 'description' => 'Payroll runs, W-2/1099 generation, tax deposits'],
            ['name' => '05 Audit & Compliance', 'description' => 'Internal audits, compliance checks, regulatory filings'],
            ['name' => '06 Client Communication & Reporting', 'description' => 'Monthly reports, client meetings, status updates'],
            ['name' => '07 Financial Analysis & Advisory', 'description' => 'Financial statements, advisory reports, forecasting'],
            ['name' => '08 Document Management & Archiving', 'description' => 'Secure document storage, retention, retrieval'],
            ['name' => '09 Deadlines & Progress Tracking', 'description' => 'Tax deadlines, filing calendars, progress reports'],
            ['name' => '10 Year-End & Strategy Review', 'description' => 'Year-end close, tax planning, annual strategy'],
        ];

        foreach ($groups as $g) {
            WorkGroup::firstOrCreate(['name' => $g['name']], $g);
        }
    }
}
