<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BranchController extends Controller
{
    public function index()
    {
        $branches = Branch::query()
            ->where('business_id', auth()->user()->business_id)
            ->latest('id')
            ->paginate(15);

        return view('admin.branches.index', compact('branches'));
    }

    public function create()
    {
        return view('admin.branches.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('branches', 'name')->where(fn ($q) => $q->where('business_id', auth()->user()->business_id)),
            ],
            'code' => [
                'nullable', 'string', 'max:50',
                Rule::unique('branches', 'code')->where(fn ($q) => $q->where('business_id', auth()->user()->business_id)),
            ],
            'branch_type' => ['required', 'string', 'max:50'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'state' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ]);

        Branch::create([
            'business_id' => auth()->user()->business_id,
            'name' => strtoupper($request->name),
            'code' => strtoupper((string) $request->code),
            'branch_type' => $request->branch_type,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'email' => $request->email,
            'gstin' => strtoupper((string) $request->gstin),
            'state' => $request->state,
            'city' => $request->city,
            'address' => $request->address,
            'status' => $request->boolean('status', true),
        ]);

        return redirect()->route('admin.branches.index')->with('success', 'Branch created successfully.');
    }

    public function show(Branch $branch)
    {
        abort_if((int) $branch->business_id !== (int) auth()->user()->business_id, 403);
        return view('admin.branches.show', compact('branch'));
    }

    public function edit(Branch $branch)
    {
        abort_if((int) $branch->business_id !== (int) auth()->user()->business_id, 403);
        return view('admin.branches.edit', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        abort_if((int) $branch->business_id !== (int) auth()->user()->business_id, 403);

        $request->validate([
            'name' => [
                'required', 'string', 'max:255',
                Rule::unique('branches', 'name')->ignore($branch->id)->where(fn ($q) => $q->where('business_id', auth()->user()->business_id)),
            ],
            'code' => [
                'nullable', 'string', 'max:50',
                Rule::unique('branches', 'code')->ignore($branch->id)->where(fn ($q) => $q->where('business_id', auth()->user()->business_id)),
            ],
            'branch_type' => ['required', 'string', 'max:50'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'state' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'status' => ['nullable', 'boolean'],
        ]);

        $branch->update([
            'name' => strtoupper($request->name),
            'code' => strtoupper((string) $request->code),
            'branch_type' => $request->branch_type,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'email' => $request->email,
            'gstin' => strtoupper((string) $request->gstin),
            'state' => $request->state,
            'city' => $request->city,
            'address' => $request->address,
            'status' => $request->boolean('status', true),
        ]);

        return redirect()->route('admin.branches.index')->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch)
    {
        abort_if((int) $branch->business_id !== (int) auth()->user()->business_id, 403);

        $branch->delete();

        return redirect()->route('admin.branches.index')->with('success', 'Branch deleted successfully.');
    }
}
