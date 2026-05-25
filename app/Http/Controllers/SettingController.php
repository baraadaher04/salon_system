<?php

namespace App\Http\Controllers;

use App\Models\SalonSetting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function edit()
    {
        $settings = SalonSetting::current();

        return view('settings.edit', compact('settings'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'currency' => 'required|string|max:8',
            'loyalty_points_per_visit' => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:0',
        ]);

        SalonSetting::current()->update($data);

        return back()->with('success', 'Salon settings saved.');
    }
}
