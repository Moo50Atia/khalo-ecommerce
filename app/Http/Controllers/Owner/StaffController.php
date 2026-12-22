<?php

namespace App\Http\Controllers\Owner;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index()
    {
        $staff = User::query()
            ->whereIn('role', [UserRole::ADMIN->value, UserRole::OWNER->value])
            ->select('id', 'name', 'email', 'role', 'status', 'mfa_enabled', 'created_at')
            ->get();

        return response()->json(['staff' => $staff]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        $admin = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => UserRole::ADMIN->value,
            'status' => 'active',
        ]);

        return response()->json([
            'id' => $admin->id,
            'email' => $admin->email,
            'role' => $admin->role,
        ], 201);
    }
}
