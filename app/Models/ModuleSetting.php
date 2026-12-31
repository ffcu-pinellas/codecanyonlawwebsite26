<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ModuleSetting extends Model
{
    protected $table = 'module_settings';

    protected $fillable = [
        'key',
        'label',
        'enabled',
        'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
    ];

    public const DEFAULT_MODULES = [
        'recruitment' => ['label' => 'Recruitment', 'enabled' => true],
        'interviews' => ['label' => 'Interviews', 'enabled' => true],
        'work_groups' => ['label' => 'Work Groups', 'enabled' => true],
        'tasks' => ['label' => 'Tasks', 'enabled' => true],
        'it_equipment' => ['label' => 'IT & Equipment', 'enabled' => false],
        'messages' => ['label' => 'Message Hub', 'enabled' => true],
        'onboarding' => ['label' => 'Onboarding', 'enabled' => true],
        'payroll' => ['label' => 'Payroll', 'enabled' => false],
        'documents' => ['label' => 'Documents', 'enabled' => true],
        'time_logs' => ['label' => 'Time Logs', 'enabled' => false],
        'financial_ledger' => ['label' => 'Financial Ledger', 'enabled' => false],
        'payout_banking' => ['label' => 'Payout & Banking Profile', 'enabled' => false],
        'invoices' => ['label' => 'Invoices & Billing', 'enabled' => false],
    ];

    public static function isEnabled(string $key): bool
    {
        try {
            if (Schema::hasTable('module_settings')) {
                $row = static::where('key', $key)->first();
                if ($row) {
                    return (bool) $row->enabled;
                }
            }
        } catch (\Throwable $e) {
        }

        return (bool) (self::DEFAULT_MODULES[$key]['enabled'] ?? true);
    }

    public static function syncDefaults(): void
    {
        if (!Schema::hasTable('module_settings')) {
            return;
        }
        foreach (self::DEFAULT_MODULES as $key => $meta) {
            static::firstOrCreate(
                ['key' => $key],
                ['label' => $meta['label'], 'enabled' => $meta['enabled']]
            );
        }
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
