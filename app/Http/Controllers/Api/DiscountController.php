<?php

namespace App\Http\Controllers\Api;

use App\Models\Discount;
use App\Models\Pillar;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DiscountController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $discounts = Discount::with(['product','pillar'])
            ->when($request->search, fn($q) => $q->whereHas('product', fn($p) =>
                $p->where('material_code', 'like', "%{$request->search}%")
                  ->orWhere('material_description', 'like', "%{$request->search}%")
                  ->orWhere('brand', 'like', "%{$request->search}%")))
            ->when($request->pillar_id, fn($q) => $q->where('pillar_id', $request->pillar_id))
            ->when($request->pillar, function ($q) use ($request) {
                $pillar = Pillar::where('pillar_number', (string)$request->pillar)->first();
                if ($pillar) $q->where('pillar_id', $pillar->id);
            })
            ->orderByDesc('created_at')
            ->paginate(min((int)($request->per_page ?? 20), 100));

        return $this->paginated($discounts);
    }

    public function show(int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        return $this->success(Discount::with(['product','pillar'])->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $data = $this->validatedData($request);
        $data['max_value_pct'] = (float)$data['max_value_pct'] / 100;
        $data['created_by'] = Auth::id();
        $discount = Discount::create($data);
        return $this->success($discount->load(['product','pillar']), 'Discount created.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $discount = Discount::findOrFail($id);
        $data = $this->validatedData($request);
        $data['max_value_pct'] = (float)$data['max_value_pct'] / 100;
        $discount->update($data);
        return $this->success($discount->fresh(['product','pillar']), 'Discount updated.');
    }

    public function destroy(int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        Discount::findOrFail($id)->update(['is_active' => false]);
        return $this->success(null, 'Discount set to inactive.');
    }

    public function lookup(Request $request): JsonResponse
    {
        $request->validate([
            'product_id'    => 'nullable|exists:tbl_products,id',
            'pillar_id'     => 'nullable|exists:tbl_pillars,id',
        ]);

        $productId = $request->product_id;
        $pillarId = $request->pillar_id;
        $discount = ($productId && $pillarId) ? Discount::findForProduct((int)$productId, (int)$pillarId) : null;

        if (!$discount) return $this->success(null, 'No active discount found for this product and pillar.');

        return $this->success([
            'id'            => $discount->id,
            'product_id'    => $discount->product_id,
            'pillar_id'     => $discount->pillar_id,
            'material_code' => $discount->product?->material_code,
            'brand'         => $discount->product?->brand,
            'pillar'        => $discount->pillar?->pillar_number,
            'pillar_name'   => $discount->pillar?->pillar_name,
            'max_value_pct' => (float)$discount->max_value_pct * 100,
            'zslp'          => (float)$discount->zslp,
            'valid_from'    => $discount->valid_from?->toDateString(),
            'valid_to'      => $discount->valid_to?->toDateString(),
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120']);

        $rows = IOFactory::load($request->file('file')->getRealPath())->getActiveSheet()->toArray();
        $headerRow = array_shift($rows);
        $cols = []; foreach ($headerRow as $i => $h) $cols[strtolower(trim($h ?? ''))] = $i;
        $created = $updated = $skipped = 0; $errors = [];

        DB::transaction(function () use ($rows, $cols, &$created, &$updated, &$skipped, &$errors) {
            foreach ($rows as $ri => $row) {
                if (empty(array_filter($row))) { $skipped++; continue; }
                $productId = (int)trim($row[$cols['product_id'] ?? -1] ?? 0);
                $pillarId = (int)trim($row[$cols['pillar_id'] ?? -1] ?? 0);
                $validFrom = trim($row[$cols['valid_from'] ?? -1] ?? '');
                $product = Product::find($productId);
                $pillar = Pillar::find($pillarId);

                if (!$product || !$pillar || !$validFrom) {
                    $skipped++; $errors[] = 'Row '.($ri + 2).': valid product_id, pillar_id and valid_from are required.'; continue;
                }

                $data = [
                    'product_id'    => $product->id,
                    'pillar_id'     => $pillar->id,
                    'max_value_pct' => ((float)trim($row[$cols['max_value_pct'] ?? -1] ?? 0)) / 100,
                    'zslp'          => (float)trim($row[$cols['zslp'] ?? -1] ?? 0),
                    'valid_from'    => $validFrom,
                    'valid_to'      => trim($row[$cols['valid_to'] ?? -1] ?? '') ?: null,
                    'is_active'     => true,
                    'created_by'    => Auth::id(),
                ];

                $existing = Discount::where('product_id', $product->id)->where('pillar_id', $pillar->id)->whereDate('valid_from', $validFrom)->first();
                if ($existing) { $existing->update($data); $updated++; } else { Discount::create($data); $created++; }
            }
        });

        return $this->success(compact('created', 'updated', 'skipped', 'errors'), "Import complete: {$created} created, {$updated} updated, {$skipped} skipped.");
    }

    public function template(): StreamedResponse
    {
        $headers = ['pillar_id','product_id','max_value_pct','zslp','valid_from','valid_to'];
        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w'); fputcsv($out, $headers); fputcsv($out, ['1','1','20','16400.00', date('Y-m-d'), '']); fclose($out);
        }, 'discount_template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'product_id'    => 'nullable|exists:tbl_products,id',
            'pillar_id'     => 'nullable|exists:tbl_pillars,id',
            'max_value_pct' => 'required|numeric|min:0|max:100',
            'zslp'          => 'required|numeric|min:0',
            'valid_from'    => 'required|date',
            'valid_to'      => 'nullable|date|after_or_equal:valid_from',
            'is_active'     => 'boolean',
            'notes'         => 'nullable|string|max:500',
        ]);

        validator($validated, ['product_id' => 'required|exists:tbl_products,id', 'pillar_id' => 'required|exists:tbl_pillars,id'])->validate();
        return $validated;
    }
}
