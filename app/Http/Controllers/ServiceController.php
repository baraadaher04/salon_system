<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::with('category')->latest('id')->paginate(15);
        $categories = ServiceCategory::orderBy('name')->get();

        return view('services.index', compact('services', 'categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'service_category_id' => 'nullable|exists:service_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:15|max:480',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $data['service_category_id'] = $data['service_category_id'] ?: null;

        Service::create($data);

        return redirect()->route('services.index')->with('success', 'Service added.');
    }

    public function update(Request $request, Service $service)
    {
        $data = $request->validate([
            'service_category_id' => 'nullable|exists:service_categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'duration_minutes' => 'required|integer|min:15|max:480',
            'price' => 'required|numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $data['service_category_id'] = $data['service_category_id'] ?: null;

        $service->update($data);

        return back()->with('success', 'Service updated.');
    }

    public function destroy(Service $service)
    {
        $service->delete();

        return back()->with('success', 'Service removed.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'color' => 'nullable|string|max:20',
        ]);

        ServiceCategory::create($data);

        return back()->with('success', 'Category added.');
    }
}
