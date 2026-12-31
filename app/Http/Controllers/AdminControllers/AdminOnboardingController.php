<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\Applicant;
use App\Models\ModuleSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminOnboardingController extends Controller
{
    public function index()
    {
        ModuleSetting::syncDefaults();

        $moduleSettings = Schema::hasTable('module_settings')
            ? ModuleSetting::orderBy('id')->get()
            : collect(ModuleSetting::DEFAULT_MODULES)->map(fn ($m, $k) => (object) [
                'key' => $k,
                'label' => $m['label'],
                'enabled' => $m['enabled'],
            ]);

        $staff = User::role('staff')->orderBy('name')->get();
        $applicants = Applicant::where('status', 'approved')->with('convertedUser')->orderBy('name')->get();
        $allModules = ModuleSetting::DEFAULT_MODULES;

        return view('backend.pages.recruitment.onboarding', compact(
            'moduleSettings',
            'staff',
            'applicants',
            'allModules'
        ));
    }

    public function saveGlobalModules(Request $request)
    {
        ModuleSetting::syncDefaults();
        $enabledKeys = $request->input('global_modules', []);
        $staffMap = $request->input('module_staff', []);

        foreach (ModuleSetting::DEFAULT_MODULES as $key => $meta) {
            ModuleSetting::updateOrCreate(
                ['key' => $key],
                [
                    'label' => $meta['label'],
                    'enabled' => in_array($key, $enabledKeys, true),
                    'updated_by' => Auth::id(),
                ]
            );
        }

        // Sync per-module staff assignments if provided
        if (is_array($staffMap) && !empty($staffMap)) {
            $allStaff = User::role('staff')->get();
            foreach ($allStaff as $member) {
                $assignedModules = $member->getEnabledModules();
                foreach (ModuleSetting::DEFAULT_MODULES as $key => $meta) {
                    if (!array_key_exists($key, $staffMap)) {
                        continue;
                    }
                    $selectedIds = array_map('intval', (array) $staffMap[$key]);
                    if (in_array((int) $member->id, $selectedIds, true)) {
                        if (!in_array($key, $assignedModules, true)) {
                            $assignedModules[] = $key;
                        }
                    } else {
                        $assignedModules = array_values(array_diff($assignedModules, [$key]));
                    }
                }
                $member->enabled_modules = array_values(array_unique($assignedModules));
                $member->save();
            }
        }

        return redirect()->back()->with('success', 'Module settings saved successfully.');
    }

    public function updateStaffModules(Request $request, $userId)
    {
        $user = User::findOrFail($userId);
        $modules = $request->input('modules', []);
        $user->enabled_modules = array_values(array_unique(array_filter((array) $modules)));
        $user->save();

        return redirect()->back()->with('success', 'Module access updated for ' . $user->name . '.');
    }

    public function update(Request $request, $id)
    {
        $applicant = Applicant::findOrFail($id);
        if (!$applicant->converted_user_id) {
            return redirect()->back()->with('error', 'Applicant not converted to staff.');
        }
        $user = User::findOrFail($applicant->converted_user_id);
        $modules = $request->input('modules', []);
        $user->enabled_modules = array_values(array_unique($modules));
        $user->save();

        return redirect()->back()->with('success', 'Modules updated for ' . $applicant->name . '.');
    }
}
