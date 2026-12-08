<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeletedInvoice;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeletedInvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $records = DeletedInvoice::query()
            ->with(['deleter', 'branch'])
            ->where('business_id', auth()->user()->business_id)
            ->when($request->filled('type'), fn ($query) => $query->where('invoice_type', $request->type))
            ->when($request->filled('search'), function ($query) use ($request) {
                $query->where('invoice_number', 'like', '%'.trim((string) $request->search).'%');
            })
            ->latest('deleted_on')
            ->paginate(20)
            ->withQueryString();

        return view('admin.deleted-invoices.index', compact('records'));
    }

    public function show(DeletedInvoice $deletedInvoice): View
    {
        abort_unless((int) $deletedInvoice->business_id === (int) auth()->user()->business_id, 403);
        $deletedInvoice->load(['deleter', 'branch']);

        return view('admin.deleted-invoices.show', compact('deletedInvoice'));
    }
}
