<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TermCondition;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TermConditionController extends Controller
{
    public function index()
    {
        $terms = TermCondition::query()
            ->where('business_id', auth()->user()->business_id)
            ->orderBy('group_name')->orderBy('sort_order')->paginate(30);

        return view('admin.term-conditions.index', compact('terms'));
    }

    public function create()
    {
        return view('admin.term-conditions.create');
    }

    public function store(Request $request)
    {
        TermCondition::create([
            'business_id' => auth()->user()->business_id,
            ...$this->validated($request),
            'status' => $request->boolean('status', true),
        ]);

        return redirect()->route('admin.term-conditions.index')->with('success', 'Term added.');
    }

    public function edit(TermCondition $termCondition)
    {
        $this->authorizeBusiness($termCondition);

        return view('admin.term-conditions.edit', compact('termCondition'));
    }

    public function update(Request $request, TermCondition $termCondition)
    {
        $this->authorizeBusiness($termCondition);
        $termCondition->update([
            ...$this->validated($request),
            'status' => $request->boolean('status'),
        ]);

        return redirect()->route('admin.term-conditions.index')->with('success', 'Term updated.');
    }

    public function destroy(TermCondition $termCondition)
    {
        $this->authorizeBusiness($termCondition);
        $termCondition->delete();

        return back()->with('success', 'Term removed.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'group_name' => ['required', 'string', 'max:100'],
            'content' => ['required', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(['0', '1', 0, 1])],
        ]);
    }

    private function authorizeBusiness(TermCondition $term): void
    {
        abort_if((int) $term->business_id !== (int) auth()->user()->business_id, 403);
    }
}
