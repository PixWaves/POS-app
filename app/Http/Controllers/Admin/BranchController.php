<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'invoice_prefix' => ['nullable', 'string', 'max:30'],
            'invoice_start_number' => ['nullable', 'integer', 'min:1'],
            'proforma_prefix' => ['nullable', 'string', 'max:30'],
            'proforma_start_number' => ['nullable', 'integer', 'min:1'],
            'branch_type' => ['required', 'string', 'max:50'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'state' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'invoice_footer' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['nullable', 'boolean'],
        ]);

        $logoPath = $request->hasFile('logo')
            ? $request->file('logo')->store('business-logos', 'public')
            : null;

        Branch::create([
            'business_id' => auth()->user()->business_id,
            'name' => strtoupper($request->name),
            'code' => strtoupper((string) $request->code),
            'invoice_prefix' => strtoupper((string) $request->invoice_prefix),
            'invoice_start_number' => (int) ($request->invoice_start_number ?: 1),
            'proforma_prefix' => strtoupper((string) ($request->proforma_prefix ?: $request->invoice_prefix)),
            'proforma_start_number' => (int) ($request->proforma_start_number ?: 1),
            'branch_type' => $request->branch_type,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'email' => $request->email,
            'gstin' => strtoupper((string) $request->gstin),
            'state' => $request->state,
            'city' => $request->city,
            'address' => $request->address,
            'invoice_footer' => $request->invoice_footer,
            'logo_path' => $logoPath,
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
            'invoice_prefix' => ['nullable', 'string', 'max:30'],
            'invoice_start_number' => ['nullable', 'integer', 'min:1'],
            'proforma_prefix' => ['nullable', 'string', 'max:30'],
            'proforma_start_number' => ['nullable', 'integer', 'min:1'],
            'branch_type' => ['required', 'string', 'max:50'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gstin' => ['nullable', 'string', 'max:30'],
            'state' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
            'invoice_footer' => ['nullable', 'string'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'status' => ['nullable', 'boolean'],
        ]);

        $logoPath = $branch->logo_path;
        if ($request->boolean('remove_logo') && $logoPath) {
            Storage::disk('public')->delete($logoPath);
            $logoPath = null;
        }
        if ($request->hasFile('logo')) {
            if ($logoPath) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = $request->file('logo')->store('business-logos', 'public');
        }

        $branch->update([
            'name' => strtoupper($request->name),
            'code' => strtoupper((string) $request->code),
            'invoice_prefix' => strtoupper((string) $request->invoice_prefix),
            'invoice_start_number' => (int) ($request->invoice_start_number ?: 1),
            'proforma_prefix' => strtoupper((string) ($request->proforma_prefix ?: $request->invoice_prefix)),
            'proforma_start_number' => (int) ($request->proforma_start_number ?: 1),
            'branch_type' => $request->branch_type,
            'contact_person' => $request->contact_person,
            'phone' => $request->phone,
            'email' => $request->email,
            'gstin' => strtoupper((string) $request->gstin),
            'state' => $request->state,
            'city' => $request->city,
            'address' => $request->address,
            'invoice_footer' => $request->invoice_footer,
            'logo_path' => $logoPath,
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
