<div>
    <label class="block text-sm font-medium mb-1">Name *</label>
    <input name="name" value="{{ old('name', $client->name ?? '') }}" required class="w-full rounded-lg border-slate-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Phone *</label>
    <input name="phone" value="{{ old('phone', $client->phone ?? '') }}" required class="w-full rounded-lg border-slate-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Email</label>
    <input type="email" name="email" value="{{ old('email', $client->email ?? '') }}" class="w-full rounded-lg border-slate-300">
</div>
<div>
    <label class="block text-sm font-medium mb-1">Gender</label>
    <select name="gender" class="w-full rounded-lg border-slate-300">
        <option value="">—</option>
        @foreach(['female','male','other'] as $g)
            <option value="{{ $g }}" @selected(old('gender', $client->gender ?? '') === $g)>{{ ucfirst($g) }}</option>
        @endforeach
    </select>
</div>
<div>
    <label class="block text-sm font-medium mb-1">Address</label>
    <textarea name="address" rows="2" class="w-full rounded-lg border-slate-300">{{ old('address', $client->address ?? '') }}</textarea>
</div>
<div>
    <label class="block text-sm font-medium mb-1">Notes</label>
    <textarea name="notes" rows="2" class="w-full rounded-lg border-slate-300">{{ old('notes', $client->notes ?? '') }}</textarea>
</div>
