<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PriceLabel;
use App\Services\PriceLabelAccessService;
use App\Services\PriceLabelRenderer;
use Illuminate\Http\Request;

class MobilePriceLabelController extends Controller
{
    public function __construct(
        private readonly PriceLabelAccessService $access,
        private readonly PriceLabelRenderer $renderer,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $branchIds = $this->access->branchIds($user);
        $branchId = $request->integer('branch_id');

        if ($branchId && ! in_array($branchId, $branchIds, true)) {
            abort(403, 'You are not allowed to access this branch.');
        }

        $labels = $this->access
            ->scopeLabels(PriceLabel::query(), $user)
            ->with('branch:id,name')
            ->when($branchId, fn ($query) => $query->where('branch_id', $branchId))
            ->when($request->filled('search'), fn ($query) => $query->where(
                'model_no',
                'like',
                '%'.trim((string) $request->input('search')).'%',
            ))
            ->latest()
            ->paginate(min(max($request->integer('per_page', 20), 1), 100));

        return response()->json([
            'data' => $labels->getCollection()->map(fn (PriceLabel $label) => $this->toPayload($label))->values(),
            'meta' => [
                'current_page' => $labels->currentPage(),
                'last_page' => $labels->lastPage(),
                'per_page' => $labels->perPage(),
                'total' => $labels->total(),
            ],
        ]);
    }

    public function show(Request $request, PriceLabel $priceLabel)
    {
        $this->access->ensureLabel($request->user(), $priceLabel);
        $priceLabel->load('branch:id,name');

        return response()->json(['data' => $this->toPayload($priceLabel)]);
    }

    public function image(Request $request, PriceLabel $priceLabel)
    {
        $this->access->ensureLabel($request->user(), $priceLabel);

        return response($this->renderer->renderPng($priceLabel), 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'inline; filename="price-label-'.$priceLabel->id.'-48x30mm.png"',
            'Cache-Control' => 'private, no-cache, must-revalidate',
        ]);
    }

    public function markPrinted(Request $request, PriceLabel $priceLabel)
    {
        $this->access->ensureLabel($request->user(), $priceLabel);
        $priceLabel->increment('print_count');
        $priceLabel->forceFill(['last_printed_at' => now()])->save();
        $priceLabel->refresh()->load('branch:id,name');

        return response()->json([
            'message' => 'Print recorded.',
            'data' => $this->toPayload($priceLabel),
        ]);
    }

    private function toPayload(PriceLabel $label): array
    {
        return $this->renderer->payload(
            $label,
            route('api.mobile.price-labels.image', [
                'priceLabel' => $label->id,
                'v' => PriceLabelRenderer::LAYOUT_VERSION,
            ]),
        );
    }
}
