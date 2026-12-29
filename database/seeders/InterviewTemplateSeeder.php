<?php

namespace Database\Seeders;

use App\Models\InterviewTemplate;
use Illuminate\Database\Seeder;

class InterviewTemplateSeeder extends Seeder
{
    public function run()
    {
        $templates = [
            [
                'title' => 'Staff Accountant Assessment',
                'role_target' => 'Staff Accountant',
                'stage' => 'technical',
                'pass_threshold' => 70,
                'max_attempts' => 1,
                'questions' => [
                    ['q' => 'A client brings you a shoebox of receipts and bank statements for the entire year. Walk me through how you would organize, categorize, and enter this data into our accounting system. What would you do if some receipts are missing or illegible?', 'minutes' => 5],
                    ['q' => 'You notice a $5,000 discrepancy between the client\'s bank statement and their QuickBooks ledger. Describe your step-by-step process to find and resolve this discrepancy.', 'minutes' => 5],
                    ['q' => 'A client asks you to explain the difference between a W-2 and a 1099 to their new employee. How would you explain it in simple terms, and what forms would you need to file for each?', 'minutes' => 5],
                ],
            ],
            [
                'title' => 'Tax Preparer Assessment',
                'role_target' => 'Tax Preparer',
                'stage' => 'technical',
                'pass_threshold' => 70,
                'max_attempts' => 1,
                'questions' => [
                    ['q' => 'A client is self-employed and wants to know what business expenses they can deduct. Give me 5 specific examples of deductible expenses and explain why each qualifies.', 'minutes' => 5],
                    ['q' => 'A client received a notice from the IRS about a math error on their return. Walk me through how you would handle this — from reviewing the notice to responding to the IRS.', 'minutes' => 5],
                    ['q' => 'Explain the difference between standard deduction and itemized deduction. Give me a scenario where itemizing would be better and one where standard deduction is better.', 'minutes' => 5],
                ],
            ],
            [
                'title' => 'Bookkeeper Assessment',
                'role_target' => 'Bookkeeper',
                'stage' => 'technical',
                'pass_threshold' => 70,
                'max_attempts' => 1,
                'questions' => [
                    ['q' => 'You are reconciling a client\'s bank account and find 15 transactions that don\'t match any entries in QuickBooks. Describe your process to investigate and resolve these discrepancies.', 'minutes' => 5],
                    ['q' => 'A client\'s profit and loss statement shows a net loss for the quarter, but the owner says they "made money." How would you explain this to the client in simple terms?', 'minutes' => 5],
                    ['q' => 'You need to set up a new client\'s chart of accounts from scratch. What are the 5 main categories you would include, and give me 2-3 sub-accounts under each.', 'minutes' => 5],
                ],
            ],
            [
                'title' => 'Data Entry Clerk Assessment',
                'role_target' => 'Data Entry Clerk',
                'stage' => 'technical',
                'pass_threshold' => 70,
                'max_attempts' => 1,
                'questions' => [
                    ['q' => 'You are given a stack of 100 receipts to enter into the system. 10 of them are faded and hard to read. Describe how you would handle this situation to ensure accuracy.', 'minutes' => 5],
                    ['q' => 'You notice that a client\'s expense entry has the wrong category (e.g., "Office Supplies" instead of "Meals & Entertainment"). What would you do, and how would you prevent this from happening again?', 'minutes' => 5],
                    ['q' => 'Explain your process for double-checking your work before submitting a batch of data entries. What steps would you take to catch errors?', 'minutes' => 5],
                ],
            ],
            [
                'title' => 'Admin Supervisor Assessment',
                'role_target' => 'Admin Supervisor',
                'stage' => 'technical',
                'pass_threshold' => 70,
                'max_attempts' => 1,
                'questions' => [
                    ['q' => 'A staff member consistently misses deadlines on assigned tasks. Describe your approach to addressing this — from the first conversation to potential escalation.', 'minutes' => 5],
                    ['q' => 'You have 3 urgent client requests and only 2 available staff members. How would you prioritize and assign the work?', 'minutes' => 5],
                    ['q' => 'A client is unhappy with the quality of work delivered by one of your staff members. Walk me through how you would handle this situation with both the client and the staff member.', 'minutes' => 5],
                ],
            ],
            [
                'title' => 'Marketing Assistant Internship Assessment',
                'role_target' => 'Marketing Assistant',
                'stage' => 'screening',
                'pass_threshold' => 60,
                'max_attempts' => 2,
                'questions' => [
                    ['q' => 'Imagine Your CPA Expert is helping a small business attract more customers. Which platforms would you recommend, what type of content would you create, and why?', 'minutes' => 5],
                    ['q' => 'A social media post you helped prepare receives very little engagement. How would you assess what went wrong, and what practical changes would you make to improve the next post?', 'minutes' => 5],
                    ['q' => 'You are asked to help promote a new service with a limited budget. Outline a simple marketing plan, including the target audience, key message, promotional channels, and how you would measure success.', 'minutes' => 5],
                ],
            ],
        ];

        foreach ($templates as $t) {
            InterviewTemplate::firstOrCreate(['title' => $t['title']], $t);
        }
    }
}
