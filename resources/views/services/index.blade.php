@extends('layouts.app')
@section('title', 'Services')

@section('content')
<div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border shadow-sm overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-slate-50"><tr>
                <th class="text-left px-6 py-3">Service</th>
                <th class="text-left px-6 py-3">Category</th>
                <th class="text-left px-6 py-3">Duration</th>
                <th class="text-left px-6 py-3">Price</th>
                <th></th>
            </tr></thead>
            <tbody class="divide-y">
                @foreach($services as $service)
                <tr>
                    <td class="px-6 py-3 font-medium">{{ $service->name }}</td>
                    <td class="px-6 py-3">{{ $service->category?->name ?? '—' }}</td>
                    <td class="px-6 py-3">{{ $service->duration_minutes }} min</td>
                    <td class="px-6 py-3">${{ number_format($service->price, 2) }}</td>
                    <td class="px-6 py-3 text-right">
                        <form method="POST" action="{{ route('services.destroy', $service) }}" onsubmit="return confirm('Delete?')">
                            @csrf @method('DELETE')
                            <button class="text-red-600 text-xs">Delete</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $services->links() }}
    </div>
    <div class="space-y-6">
        <div class="bg-white rounded-xl border p-6 shadow-sm">
            <h3 class="font-semibold mb-3">Add Service</h3>
            <form method="POST" action="{{ route('services.store') }}" class="space-y-3 text-sm">
                @csrf
                <select name="service_category_id" class="w-full rounded-lg border-slate-300">
                    <option value="" @selected(old('service_category_id', '') === '' || old('service_category_id') === null)>No category</option>
                    @foreach($categories as $cat)<option value="{{ $cat->id }}" @selected((string) old('service_category_id') === (string) $cat->id)>{{ $cat->name }}</option>@endforeach
                </select>
                <input name="name" value="{{ old('name') }}" placeholder="Name" required maxlength="255" class="w-full rounded-lg border-slate-300">
                <input name="duration_minutes" type="number" min="15" max="480" value="{{ old('duration_minutes', 30) }}" required class="w-full rounded-lg border-slate-300">
                <input name="price" type="number" step="0.01" min="0" value="{{ old('price') }}" placeholder="Price" required class="w-full rounded-lg border-slate-300">
                <button class="w-full py-2 bg-fuchsia-600 text-white rounded-lg">Add</button>
            </form>
        </div>
        <div class="bg-white rounded-xl border p-6 shadow-sm">
            <h3 class="font-semibold mb-3">Add Category</h3>
            <form method="POST" action="{{ route('service-categories.store') }}" class="flex gap-2">
                @csrf
                <input name="name" placeholder="Category name" required class="flex-1 rounded-lg border-slate-300 text-sm">
                <button class="px-3 py-2 bg-slate-800 text-white rounded-lg text-sm">Add</button>
            </form>
        </div>
    </div>
</div>
@endsection
