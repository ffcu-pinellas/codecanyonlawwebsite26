<?php

namespace App\Http\Controllers\AdminControllers;

use App\Http\Controllers\Controller;
use App\Models\ItEquipment;
use App\Models\User;
use Illuminate\Http\Request;

class AdminItEquipmentController extends Controller
{
    public function index()
    {
        $equipment = ItEquipment::with(['assignee', 'applicant'])->orderBy('created_at', 'desc')->get();
        $staff = User::role('staff')->orderBy('name')->get();
        $applicants = \App\Models\Applicant::orderBy('name')->get();
        $statuses = ItEquipment::STATUSES;
        $categories = ItEquipment::CATEGORIES;

        return view('backend.pages.it-equipment.index', compact('equipment', 'staff', 'applicants', 'statuses', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'serial_number' => 'nullable|string|max:150',
            'tracking_number' => 'nullable|string|max:150',
            'carrier' => 'nullable|string|max:100',
            'expected_delivery_at' => 'nullable|date',
            'asset_tag' => 'nullable|string|max:100|unique:it_equipment,asset_tag',
            'status' => ['required', \Illuminate\Validation\Rule::in(ItEquipment::STATUSES)],
            'assigned_to' => 'nullable|exists:users,id',
            'applicant_id' => 'nullable|exists:applicants,id',
            'notes' => 'nullable|string',
        ]);

        if (!empty($validated['assigned_to'])) {
            $validated['assigned_at'] = now();
            if ($validated['status'] === 'available') {
                $validated['status'] = 'assigned';
            }
        }

        ItEquipment::create($validated);

        return redirect()->route('admin.it-equipment.index')->with('success', 'Equipment item added successfully.');
    }

    public function update(Request $request, $id)
    {
        $item = ItEquipment::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'serial_number' => 'nullable|string|max:150',
            'asset_tag' => 'nullable|string|max:100|unique:it_equipment,asset_tag,' . $item->id,
            'status' => ['required', \Illuminate\Validation\Rule::in(ItEquipment::STATUSES)],
            'assigned_to' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
        ]);

        if (!empty($validated['assigned_to']) && $item->assigned_to != $validated['assigned_to']) {
            $validated['assigned_at'] = now();
            $validated['acknowledged_at'] = null;
            if ($validated['status'] === 'available') {
                $validated['status'] = 'assigned';
            }
        } elseif (empty($validated['assigned_to'])) {
            $validated['assigned_at'] = null;
            $validated['acknowledged_at'] = null;
        }

        $item->update($validated);

        return redirect()->route('admin.it-equipment.index')->with('success', 'Equipment item updated successfully.');
    }

    public function destroy($id)
    {
        $item = ItEquipment::findOrFail($id);
        $item->delete();

        return redirect()->route('admin.it-equipment.index')->with('success', 'Equipment item deleted.');
    }

    public function acknowledge($id)
    {
        $item = ItEquipment::findOrFail($id);
        $item->acknowledged_at = now();
        $item->save();

        return redirect()->back()->with('success', 'Equipment receipt acknowledged.');
    }
}
