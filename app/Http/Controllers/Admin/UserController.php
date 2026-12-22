<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\ImageUploadService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function __construct(
        protected ImageUploadService $imageUploadService,
        protected UserRepositoryInterface $userRepository
    ) {}

    public function checkEmail(Request $request)
    {
        $exists = $this->userRepository->where('email', $request->email)->count() > 0;

        return response()->json([
            'exists' => $exists,
        ]);
    }

    public function index(Request $request): View
    {
        $user = Auth::user();

        $users = $this->userRepository->getForAdmin($user, [
            'search' => $request->get('search'),
            'role' => $request->get('role'),
            'status' => $request->get('status'),
            'verified' => $request->get('verified'),
            'per_page' => 15,
        ]);

        $statistics = $this->userRepository->getStatistics();
        $roles = $this->userRepository->getRoles();
        $statuses = $this->userRepository->getStatuses();

        return view('admin.manage-users', compact(
            'users',
            'statistics',
            'roles',
            'statuses'
        ));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(UserRequest $request): RedirectResponse
    {
        try {
            $actor = Auth::user();
            $data = $request->validated();
            $requestedRole = $data['role'] ?? UserRole::CUSTOMER->value;

            // Only the Owner can provision administrator or owner accounts.
            if (in_array($requestedRole, [UserRole::ADMIN->value, UserRole::OWNER->value], true) && $actor?->role !== UserRole::OWNER->value) {
                abort(403, 'Only the store owner can provision administrative accounts.');
            }

            $data['role'] = $requestedRole;
            $data['status'] = in_array($request->input('status'), ['active', 'suspended', 'banned'], true)
                ? $request->input('status')
                : 'active';
            unset($data['avatar']);

            $user = $this->userRepository->create($data);

            if ($request->hasFile('avatar')) {
                $this->imageUploadService->uploadSingleImage($request->file('avatar'), $user, 'avatar');
            }

            return redirect()->route('admin.users.index')->with('success', 'Created successfully');
        } catch (QueryException $e) {
            if ($e->getCode() == 23000) {
                return back()->with('error', 'This email already exists. Please use another one.');
            }

            return back()->with('error', 'Something went wrong. Please try again later.');
        }
    }

    public function show(User $user): View
    {
        return view('admin.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $actor = Auth::user();

        // Protect the Owner account and prevent non-owners from modifying staff or promoting roles.
        if ($user->role === UserRole::OWNER->value && $actor?->role !== UserRole::OWNER->value) {
            abort(403, 'Only the store owner can modify the owner account.');
        }

        $data = $request->validated();
        if ($request->input('password') === '' || $request->input('password') === null) {
            $data['password'] = $user->password;
        }

        $requestedRole = $data['role'] ?? ($user->role ?? UserRole::CUSTOMER->value);
        if ($requestedRole !== $user->role && in_array($requestedRole, [UserRole::ADMIN->value, UserRole::OWNER->value], true) && $actor?->role !== UserRole::OWNER->value) {
            abort(403, 'Only the store owner can promote accounts to administrator or owner.');
        }

        $data['role'] = $requestedRole;
        $data['status'] = in_array($request->input('status'), ['active', 'suspended', 'banned'], true)
            ? $request->input('status')
            : ($user->status ?? 'active');

        if ($data['status'] === 'suspended' && $user->suspended_at === null) {
            $data['suspended_at'] = now();
        } elseif ($data['status'] === 'active') {
            $data['suspended_at'] = null;
        }

        $this->userRepository->update($user->id, $data);

        if ($request->hasFile('avatar')) {
            $this->imageUploadService->updateOrCreateImage($request->file('avatar'), $user, 'avatar');
        }

        return redirect()->route('admin.users.index')->with('success', 'Updated successfully');
    }

    public function destroy(User $user): RedirectResponse
    {
        $actor = Auth::user();

        if ($user->id === $actor?->id) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete your own account.');
        }

        if ($user->role === UserRole::OWNER->value) {
            abort(403, 'The store owner account cannot be deleted.');
        }

        if ($user->role === UserRole::ADMIN->value && $actor?->role !== UserRole::OWNER->value) {
            abort(403, 'Only the store owner can remove administrator accounts.');
        }

        $this->userRepository->delete($user->id);

        return redirect()->route('admin.users.index')->with('success', 'Deleted successfully');
    }
}
