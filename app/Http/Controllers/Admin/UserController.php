<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Mail\WelcomeUserMail;

class UserController extends Controller
{
    public function index()
    {
        $users = User::query()
            ->with(['roles'])
            ->where('business_id', auth()->user()->business_id)
            ->where('created_by', auth()->id())
            ->where('id', '!=', auth()->id())
            ->latest('id')
            ->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(StoreUserRequest $request)
    {
        $canLogin = $request->boolean('can_login');
        $plainPassword = $canLogin ? Str::random(8) : null;

        try {
            $user = User::create([
                'business_id' => auth()->user()->business_id,
                'name' => $request->name,
                'username' => $request->username,
                'email' => $request->email,
                'phone' => $request->phone,
                'designation' => $request->designation,
                'password' => $canLogin ? Hash::make($plainPassword) : null,
                'status' => $request->boolean('status', true),
                'can_login' => $canLogin,
                'email_verified_at' => $canLogin && $request->email ? now() : null,
                'created_by' => auth()->id(),
            ]);

            $user->syncRoles([$request->role]);

            if ($canLogin && !empty($user->email)) {
                try {
                    Mail::to($user->email)->send(new WelcomeUserMail($user, $plainPassword));
                    return redirect()->route('admin.users.index')
                        ->with('success', 'User created successfully and welcome email sent.');
                } catch (\Throwable $e) {
                    return redirect()->route('admin.users.index')
                        ->with('warning', 'User created successfully, but welcome email failed: ' . $e->getMessage());
                }
            }

            return redirect()->route('admin.users.index')
                ->with('success', 'User created successfully without login access.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'User creation failed: ' . $e->getMessage());
        }
    }

    public function edit(User $user)
    {
        abort_if($user->business_id !== auth()->user()->business_id, 403);
        abort_if($user->created_by !== auth()->id(), 403);

        return view('admin.users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user)
    {
        abort_if($user->business_id !== auth()->user()->business_id, 403);
        abort_if($user->created_by !== auth()->id(), 403);

        try {
            $canLogin = $request->boolean('can_login');
            $sendNewPassword = false;
            $plainPassword = null;

            if ($canLogin && (!$user->can_login || $request->boolean('reset_password'))) {
                $plainPassword = Str::random(8);
                $sendNewPassword = true;
            }

            $user->update([
                'name' => $request->name,
                'username' => $request->username,
                'email' => $request->email,
                'phone' => $request->phone,
                'designation' => $request->designation,
                'status' => $request->boolean('status', true),
                'can_login' => $canLogin,
                'password' => $sendNewPassword ? Hash::make($plainPassword) : $user->password,
                'email_verified_at' => $canLogin && $request->email ? ($user->email_verified_at ?? now()) : null,
            ]);

            if (!$canLogin) {
                $user->update([
                    'password' => null,
                    'email_verified_at' => null,
                ]);
            }

            $user->syncRoles([$request->role]);

            if ($canLogin && $sendNewPassword && !empty($user->email)) {
                try {
                    Mail::to($user->email)->send(new WelcomeUserMail($user, $plainPassword));
                    return redirect()->route('admin.users.index')
                        ->with('success', 'User updated successfully and new login details sent.');
                } catch (\Throwable $e) {
                    return redirect()->route('admin.users.index')
                        ->with('warning', 'User updated successfully, but email failed: ' . $e->getMessage());
                }
            }

            return redirect()->route('admin.users.index')
                ->with('success', 'User updated successfully.');
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'User update failed: ' . $e->getMessage());
        }
    }
}
