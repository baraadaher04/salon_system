<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request)
    {
        $clients = Client::query()
            ->when($request->search, fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%");
            }))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('clients.index', compact('clients'));
    }

    public function create()
    {
        return view('clients.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'gender' => 'nullable|in:female,male,other',
            'notes' => 'nullable|string',
        ]);

        $existing = Client::where('phone', trim($data['phone']))->first();

        if ($existing) {
            $existing->update(collect($data)->except('phone')->all());

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Existing client profile updated.',
                    'client' => $existing->fresh(),
                ]);
            }

            return redirect()
                ->route('clients.show', $existing)
                ->with('success', 'This phone number is already registered. We used the existing client profile and updated their details.');
        }

        $client = Client::create($data);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Client created successfully.',
                'client' => $client,
            ], 201);
        }

        return redirect()->route('clients.index')->with('success', 'Client created successfully.');
    }

    public function lookup(Request $request)
    {
        $phone = trim((string) $request->input('phone', ''));

        if ($phone === '') {
            return response()->json(['found' => false]);
        }

        $client = Client::where('phone', $phone)->first();

        if (! $client) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'client' => [
                'id' => $client->id,
                'name' => $client->name,
                'phone' => $client->phone,
                'email' => $client->email,
                'address' => $client->address,
                'gender' => $client->gender,
                'notes' => $client->notes,
                'profile_url' => route('clients.show', $client),
            ],
        ]);
    }

    public function show(Client $client)
    {
        $client->load(['appointments.services', 'appointments.employee', 'invoices', 'payments']);

        return view('clients.show', compact('client'));
    }

    public function edit(Client $client)
    {
        return view('clients.edit', compact('client'));
    }

    public function update(Request $request, Client $client)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:clients,phone,'.$client->id,
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'gender' => 'nullable|in:female,male,other',
            'notes' => 'nullable|string',
        ]);

        $client->update($data);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Client updated.',
                'client' => $client->fresh(),
            ]);
        }

        return redirect()->route('clients.show', $client)->with('success', 'Client updated.');
    }

    public function destroy(Client $client)
    {
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Client deleted.');
    }

    public function search(Request $request)
    {
        $clients = Client::query()
            ->where('name', 'like', '%'.$request->q.'%')
            ->orWhere('phone', 'like', '%'.$request->q.'%')
            ->limit(10)
            ->get(['id', 'name', 'phone', 'loyalty_points']);

        return response()->json($clients);
    }
}
