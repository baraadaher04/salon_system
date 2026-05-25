<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = User::role(['employee', 'receptionist', 'admin'])
            ->with('roles')
            ->orderBy('name')
            ->paginate(15);

        $roles = Role::whereNot('name', 'owner')->orderBy('name')->get();

        return view('employees.index', compact('employees', 'roles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'job_title' => 'nullable|string|max:255',
            'password' => 'required|string|min:8',
            'role' => 'required|exists:roles,name',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        $user->assignRole($data['role']);

        return back()->with('success', 'Employee created.');
    }

    public function update(Request $request, User $employee)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$employee->id,
            'phone' => 'nullable|string|max:20',
            'job_title' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'role' => 'required|exists:roles,name',
            'password' => 'nullable|string|min:8',
        ]);

        $employee->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'job_title' => $data['job_title'] ?? null,
            'is_active' => $request->boolean('is_active'),
            ...($data['password'] ? ['password' => Hash::make($data['password'])] : []),
        ]);

        $employee->syncRoles([$data['role']]);

        return back()->with('success', 'Employee updated.');
    }
}
