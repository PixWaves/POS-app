<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeUserMail;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserController extends Controller
{
    protected array $branchRestrictedRoles = [
        'Store Manager',
        'Billing',
        'Sales',
        'CRM',
        'Delivery',
    ];

    protected array $roleHierarchy = [
        'Super Admin',
        'Admin',
        'Directors',
        'Accounts',
        'Auditor',
        'Store Manager',
        'Billing',
        'Sales',
        'CRM',
        'Delivery',
    ];

    public function index()
    {
        $users = User::query()
            ->with(['roles', 'branches', 'defaultBranch'])
            ->where('business_id', auth()->user()->business_id)
            ->where('id', '!=', auth()->id())
            ->latest('id')
            ->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    private function getAllowedRoles()
    {
        $currentUser = auth()->user();
        $currentRole = $currentUser->getRoleNames()->first();

        $currentIndex = array_search($currentRole, $this->roleHierarchy);

        return array_slice($this->roleHierarchy, $currentIndex + 1);
    }

    public function create()
    {
        $branches = Branch::query()
            ->where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->orderBy('name')
            ->get();

        $roles = $this->getAllowedRoles();

        return view('admin.users.create', compact('branches', 'roles'));
    }

    public function store(Request $request)
    {
        $allowedRoles = $this->getAllowedRoles();

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'max:255', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'string'],
            'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'exists:branches,id'],
            'default_branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'status' => ['nullable', 'boolean'],
            'can_login' => ['nullable', 'boolean'],
        ]);

        if (! in_array($request->role, $allowedRoles, true)) {
            abort(403, 'Unauthorized role assignment');
        }

        if (in_array($request->role, $this->branchRestrictedRoles, true) && empty($request->branch_ids)) {
            return back()->withInput()->withErrors([
                'branch_ids' => 'At least one branch is required.',
            ]);
        }

        if (
            ! empty($request->default_branch_id) &&
            ! in_array((int) $request->default_branch_id, array_map('intval', $request->branch_ids ?? []), true)
        ) {
            return back()->withInput()->withErrors([
                'default_branch_id' => 'Default branch must be part of selected branches.',
            ]);
        }

        $plainPassword = $request->filled('password')
            ? $request->password
            : Str::random(10);

        $canLogin = $request->boolean('can_login', true);

        $user = User::create([
            'business_id' => auth()->user()->business_id,
            'name' => $request->name,
            'username' => $request->username,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => Hash::make($plainPassword),
            'default_branch_id' => $request->default_branch_id,
            'is_branch_restricted' => in_array($request->role, $this->branchRestrictedRoles, true),
            'status' => $request->boolean('status', true),
            'can_login' => $canLogin,
            'email_verified_at' => $canLogin && filled($request->email) ? now() : null,
            'created_by' => auth()->id(),
        ]);

        $user->assignRole($request->role);

        $syncData = [];
        foreach (($request->branch_ids ?? []) as $branchId) {
            $syncData[$branchId] = [
                'business_id' => auth()->user()->business_id,
                'is_primary' => (int) $request->default_branch_id === (int) $branchId,
            ];
        }

        $user->branches()->sync($syncData);

        if ($user->email && $user->can_login) {
            Mail::to($user->email)->send(new WelcomeUserMail($user, $plainPassword));
        }

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function edit(User $user)
    {
        abort_if((int) $user->business_id !== (int) auth()->user()->business_id, 403);

        $branches = Branch::query()
            ->where('business_id', auth()->user()->business_id)
            ->where('status', true)
            ->orderBy('name')
            ->get();

        $roles = $this->getAllowedRoles();

        $selectedBranchIds = $user->branches()->pluck('branches.id')->toArray();
        $currentRole = $user->getRoleNames()->first();

        return view('admin.users.edit', compact(
            'user',
            'branches',
            'roles',
            'selectedBranchIds',
            'currentRole'
        ));
    }

    public function update(Request $request, User $user)
    {
        abort_if((int) $user->business_id !== (int) auth()->user()->business_id, 403);

        $allowedRoles = $this->getAllowedRoles();

        $request->validate([
            'name' => ['required', 'string'],
            'email' => ['required', 'email'],
            'role' => ['required', 'string'],
            'status' => ['nullable', 'boolean'],
            'can_login' => ['nullable', 'boolean'],
        ]);

        if (! in_array($request->role, $allowedRoles, true)) {
            abort(403, 'Unauthorized role update');
        }

        $canLogin = $request->boolean('can_login', $user->can_login);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'status' => $request->boolean('status', $user->status),
            'can_login' => $canLogin,
        ];

        if ($canLogin && filled($request->email) && is_null($user->email_verified_at)) {
            $data['email_verified_at'] = now();
        }

        $user->update($data);
        $user->syncRoles([$request->role]);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function destroy(User $user)
    {
        abort_if((int) $user->business_id !== (int) auth()->user()->business_id, 403);

        $user->branches()->detach();
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}
