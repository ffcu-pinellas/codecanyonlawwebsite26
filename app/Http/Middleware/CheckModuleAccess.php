<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckModuleAccess
{
    /**
     * Map route patterns to module keys.
     */
    protected $moduleMap = [
        'staff.dashboard' => 'dashboard',
        'staff.tasks' => 'tasks',
        'staff.financial-ledger' => 'financial_ledger',
        'staff.payment-method' => 'payout_banking',
        'staff.invoices' => 'invoices_billing',
        'staff.documents' => 'documents',
        'staff.messages' => 'messages',
        'staff.profile' => 'profile',
        'staff.interviews' => 'interviews',
        'staff.work-groups' => 'work_groups',
        'staff.employment-letters' => 'employment_letters',
        'staff.payroll' => 'payroll',
        'staff.it-equipment' => 'it_equipment',
        'staff.reimbursements' => 'reimbursements',
    ];

    public function handle(Request $request, Closure $next, $module = null)
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->portal_access) {
            Auth::logout();
            return redirect()->route('login')->with('error', 'Your portal access has been suspended. Please contact your administrator.');
        }

        // Determine module from route name or explicit param
        $routeName = $request->route()->getName();
        $targetModule = $module;

        if (!$targetModule && $routeName) {
            foreach ($this->moduleMap as $pattern => $mod) {
                if (str_starts_with($routeName, $pattern)) {
                    $targetModule = $mod;
                    break;
                }
            }
        }

        if ($targetModule && !$user->hasModule($targetModule)) {
            return redirect()->route('staff.dashboard')
                ->with('error', 'This section is not available. Please contact your administrator.');
        }

        return $next($request);
    }
}