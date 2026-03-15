<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        if ($user->hasRole('Super Admin')) {
            return redirect()->route('super-admin.dashboard');
        }

        if ($user->hasRole('Admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole('Billing')) {
            return redirect()->route('billing.dashboard');
        }

        abort(403, 'No dashboard assigned.');
    }

    public function superAdmin()
    {
        return view('dashboards.super-admin');
    }

    public function admin()
    {
        return view('dashboards.admin');
    }

    public function billing()
    {
        return view('dashboards.billing');
    }
}
