<?php

namespace App\Http\Controllers\Owner;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $staff = User::query()
            ->whereIn('role', [UserRole::ADMIN->value, UserRole::OWNER->value])
            ->select('id', 'name', 'email', 'role', 'status', 'mfa_enabled', 'suspended_at', 'created_at')
            ->orderByDesc('role')
            ->orderBy('name')
            ->get();

        if ($request->expectsJson()) {
            return response()->json(['staff' => $staff]);
        }

        return view('admin.owner.staff.index', compact('staff'));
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

        ActivityLog::query()->create([
            'log_type' => 'owner_staff',
            'event' => 'owner_created_admin',
            'trackable_type' => User::class,
            'trackable_id' => $admin->id,
            'causer_type' => User::class,
            'causer_id' => Auth::id(),
            'properties' => ['description' => 'Owner created administrator account: '.$admin->email],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $admin->id,
                'email' => $admin->email,
                'role' => $admin->role,
            ], 201);
        }

        return redirect()->route('admin.owner.staff.index')->with('success', 'تم إنشاء حساب المدير بنجاح.');
    }

    public function toggleStatus(Request $request, int $id)
    {
        $target = User::query()->where('role', UserRole::ADMIN->value)->findOrFail($id);
        $suspending = $target->status === 'active';

        $target->forceFill([
            'status' => $suspending ? 'suspended' : 'active',
            'suspended_at' => $suspending ? now() : null,
        ])->save();

        ActivityLog::query()->create([
            'log_type' => 'owner_staff',
            'event' => $suspending ? 'owner_suspended_admin' : 'owner_activated_admin',
            'trackable_type' => User::class,
            'trackable_id' => $target->id,
            'causer_type' => User::class,
            'causer_id' => Auth::id(),
            'properties' => ['description' => ($suspending ? 'Suspended' : 'Activated').' administrator account: '.$target->email],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['id' => $target->id, 'status' => $target->status]);
        }

        return redirect()->route('admin.owner.staff.index')->with('success', 'تم تحديث حالة الحساب بنجاح.');
    }
}
