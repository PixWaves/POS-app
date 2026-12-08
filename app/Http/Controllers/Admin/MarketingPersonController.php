<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MarketingPerson;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MarketingPersonController extends Controller
{
    public function index(Request $request)
    {
        $people = MarketingPerson::query()
            ->where('business_id', $this->businessId())
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->search);
                $query->where(function ($nested) use ($search) {
                    $nested->where('name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('employee_id', 'like', "%{$search}%")
                        ->orWhere('team', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->status === 'active'))
            ->withCount('invoices')
            ->orderByDesc('status')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.marketing-people.index', compact('people'));
    }

    public function create()
    {
        return view('admin.marketing-people.create');
    }

    public function store(Request $request)
    {
        $person = MarketingPerson::create([
            'business_id' => $this->businessId(),
            ...$this->validated($request),
            'status' => $request->boolean('status', true),
        ]);

        return redirect()->route('admin.marketing-people.show', $person)
            ->with('success', 'Marketing person created successfully.');
    }

    public function show(MarketingPerson $marketingPerson)
    {
        $this->authorizeBusiness($marketingPerson);
        $marketingPerson->loadCount('invoices');

        return view('admin.marketing-people.show', compact('marketingPerson'));
    }

    public function edit(MarketingPerson $marketingPerson)
    {
        $this->authorizeBusiness($marketingPerson);

        return view('admin.marketing-people.edit', compact('marketingPerson'));
    }

    public function update(Request $request, MarketingPerson $marketingPerson)
    {
        $this->authorizeBusiness($marketingPerson);
        $marketingPerson->update([
            ...$this->validated($request, $marketingPerson->id),
            'status' => $request->boolean('status'),
        ]);

        return redirect()->route('admin.marketing-people.show', $marketingPerson)
            ->with('success', 'Marketing person updated successfully.');
    }

    public function toggleStatus(MarketingPerson $marketingPerson)
    {
        $this->authorizeBusiness($marketingPerson);
        $marketingPerson->update(['status' => ! $marketingPerson->status]);

        return back()->with('success', 'Marketing person status updated successfully.');
    }

    public function destroy(MarketingPerson $marketingPerson)
    {
        $this->authorizeBusiness($marketingPerson);
        abort_unless(auth()->user()->hasRole('Admin') || auth()->user()->can('marketing-person.delete'), 403);

        if ($marketingPerson->invoices()->exists()) {
            return back()->with('error', 'This marketing person is linked to invoices. Set the record inactive instead of deleting it.');
        }

        $marketingPerson->delete();

        return redirect()->route('admin.marketing-people.index')
            ->with('success', 'Marketing person deleted successfully.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'employee_id' => [
                'required',
                'string',
                'max:100',
                Rule::unique('marketing_people', 'employee_id')
                    ->ignore($ignoreId)
                    ->where('business_id', $this->businessId()),
            ],
            'team' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:5000'],
            'status' => ['nullable', 'boolean'],
            'joining_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function authorizeBusiness(MarketingPerson $marketingPerson): void
    {
        abort_unless((int) $marketingPerson->business_id === $this->businessId(), 403);
    }

    private function businessId(): int
    {
        return (int) auth()->user()->business_id;
    }
}
