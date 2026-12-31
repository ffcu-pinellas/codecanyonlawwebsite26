<?php

namespace Database\Seeders;

use App\Models\Interview;
use App\Models\InterviewTemplate;
use Illuminate\Database\Seeder;

class InterviewQuestionSeeder extends Seeder
{
    public function run(): void
    {
        $banks = [
            [
                'role_target' => 'Staff Accountant',
                'title' => 'Staff Accountant Screening Interview',
                'stage' => 'screening',
                'pass_threshold' => 70,
                'instructions' => 'Answer each accounting scenario thoroughly within the allotted time. Copy/paste is disabled.',
                'questions' => [
                    [
                        'q' => 'A client brings you a shoebox of receipts and bank statements for the entire year. Walk me through how you would organize, categorize, and enter this data into our accounting system. What would you do if some receipts are missing or illegible?',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'You notice a $5,000 discrepancy between the client\'s bank statement and their QuickBooks ledger. Describe your step-by-step process to find and resolve this discrepancy.',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'A client asks you to explain the difference between a W-2 and a 1099 to their new employee. How would you explain it in simple terms, and what forms would you need to file for each?',
                        'minutes' => 5,
                    ],
                ],
            ],
            [
                'role_target' => 'Tax Preparer',
                'title' => 'Tax Preparer Technical Interview',
                'stage' => 'technical',
                'pass_threshold' => 70,
                'instructions' => 'Demonstrate practical U.S. tax knowledge and client communication clarity.',
                'questions' => [
                    [
                        'q' => 'A client is self-employed and wants to know what business expenses they can deduct. Give me 5 specific examples of deductible expenses and explain why each qualifies.',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'A client received a notice from the IRS about a math error on their return. Walk me through how you would handle this — from reviewing the notice to responding to the IRS.',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'Explain the difference between standard deduction and itemized deduction. Give me a scenario where itemizing would be better and one where standard deduction would be better.',
                        'minutes' => 5,
                    ],
                ],
            ],
            [
                'role_target' => 'Bookkeeper',
                'title' => 'Bookkeeper Screening Interview',
                'stage' => 'screening',
                'pass_threshold' => 70,
                'instructions' => 'Respond clearly with practical bookkeeping and reconciliation steps.',
                'questions' => [
                    [
                        'q' => 'You are reconciling a client\'s bank account and find 15 transactions that don\'t match any entries in QuickBooks. Describe your process to investigate and resolve these discrepancies.',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'A client\'s profit and loss statement shows a net loss for the quarter, but the owner says they \'made money.\' How would you explain this to the client in simple terms?',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'You need to set up a new client\'s chart of accounts from scratch. What are the 5 main categories you would include, and give me 2-3 sub-accounts under each.',
                        'minutes' => 5,
                    ],
                ],
            ],
            [
                'role_target' => 'Data Entry Clerk',
                'title' => 'Data Entry Clerk Accuracy Interview',
                'stage' => 'screening',
                'pass_threshold' => 70,
                'instructions' => 'Focus on accuracy, verification procedures, and attention to detail.',
                'questions' => [
                    [
                        'q' => 'You are given a stack of 100 receipts to enter into the system. 10 of them are faded and hard to read. Describe how you would handle this situation to ensure accuracy.',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'You notice that a client\'s expense entry has the wrong category (e.g., \'Office Supplies\' instead of \'Meals & Entertainment\'). What would you do, and how would you prevent this from happening again?',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'Explain your process for double-checking your work before submitting a batch of data entries. What steps would you take to catch errors?',
                        'minutes' => 5,
                    ],
                ],
            ],
            [
                'role_target' => 'Admin/Supervisor',
                'title' => 'Admin & Supervisor Final Interview',
                'stage' => 'final',
                'pass_threshold' => 75,
                'instructions' => 'Describe your management style, prioritization framework, and client service recovery approach.',
                'questions' => [
                    [
                        'q' => 'A staff member consistently misses deadlines on assigned tasks. Describe your approach to addressing this — from the first conversation to potential escalation.',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'You have 3 urgent client requests and only 2 available staff members. How would you prioritize and assign the work?',
                        'minutes' => 5,
                    ],
                    [
                        'q' => 'A client is unhappy with the quality of work delivered by one of your staff members. Walk me through how you would handle this situation with both the client and the staff member.',
                        'minutes' => 5,
                    ],
                ],
            ],
        ];

        foreach ($banks as $bank) {
            $template = InterviewTemplate::firstOrCreate(
                ['title' => $bank['title']],
                [
                    'role_target' => $bank['role_target'],
                    'stage' => $bank['stage'],
                    'instructions' => $bank['instructions'],
                    'pass_threshold' => $bank['pass_threshold'],
                    'max_attempts' => 1,
                    'status' => 'active',
                    'questions' => $bank['questions'],
                ]
            );

            $formattedQuestions = [];
            foreach ($bank['questions'] as $idx => $item) {
                $formattedQuestions[] = [
                    'id' => $idx + 1,
                    'order' => $idx + 1,
                    'question' => $item['q'],
                    'timeLimitSeconds' => ((int) $item['minutes']) * 60,
                ];
            }

            Interview::firstOrCreate(
                ['title' => $bank['title']],
                [
                    'template_id' => $template->id,
                    'stage' => $bank['stage'],
                    'instructions' => $bank['instructions'],
                    'questions' => $formattedQuestions,
                    'status' => 'active',
                    'max_attempts' => 1,
                ]
            );
        }
    }
}
