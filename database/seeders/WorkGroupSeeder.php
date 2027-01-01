<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\WorkGroup;
use Illuminate\Database\Seeder;

class WorkGroupSeeder extends Seeder
{
    public function run(): void
    {
        $supervisor = User::role('admin')->first() ?: User::first();
        $supervisorId = $supervisor?->id;

        $groups = [
            ['name' => '01 · Client Onboarding & Intake', 'description' => 'New client welcome, document collection, engagement letter signing.'],
            ['name' => '02 · Tax Preparation & Filing', 'description' => 'Individual and corporate tax returns, deductions, and credits.'],
            ['name' => '03 · Bookkeeping & Reconciliation', 'description' => 'Monthly bookkeeping, bank reconciliation, and expense categorization.'],
            ['name' => '04 · Payroll Processing', 'description' => 'Payroll runs, W-2/1099 generation, and tax deposits.'],
            ['name' => '05 · Audit & Compliance', 'description' => 'Internal audits, compliance checks, and regulatory filings.'],
            ['name' => '06 · Client Communication & Reporting', 'description' => 'Monthly reports, client meetings, and status updates.'],
            ['name' => '07 · Financial Analysis & Advisory', 'description' => 'Financial statements, advisory reports, and forecasting.'],
            ['name' => '08 · Document Management & Archiving', 'description' => 'Secure document storage, retention, and retrieval.'],
            ['name' => '09 · Deadlines & Progress Tracking', 'description' => 'Tax deadlines, filing calendars, and progress reports.'],
            ['name' => '10 · Year-End & Strategy Review', 'description' => 'Year-end close, tax planning, and annual strategy.'],
        ];

        foreach ($groups as $g) {
            WorkGroup::firstOrCreate(
                ['name' => $g['name']],
                [
                    'description' => $g['description'],
                    'supervisor_user_id' => $supervisorId,
                    'status' => 'active',
                ]
            );
        }
    }
}
