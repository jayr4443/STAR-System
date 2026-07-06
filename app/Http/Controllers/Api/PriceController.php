<?php

namespace App\Http\Controllers\Api;

use App\Models\Pillar;
use App\Models\ProductPrice;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PriceController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $prices = ProductPrice::with(['product', 'pillar'])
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

        return $this->paginated($prices);
    }

    public function show(int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        return $this->success(ProductPrice::with(['product', 'pillar'])->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $data = $this->validatedData($request);
        ProductPrice::where('product_id', $data['product_id'])->where('pillar_id', $data['pillar_id'])->where('is_active', true)->update(['is_active' => false]);
        $price = ProductPrice::create(array_merge($data, ['created_by' => Auth::id()]));
        return $this->success($price->load(['product','pillar']), 'Price created.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $price = ProductPrice::findOrFail($id);
        $data = $this->validatedData($request);
        $price->update($data);
        return $this->success($price->fresh(['product','pillar']), 'Price updated.');
    }

    public function destroy(int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        ProductPrice::findOrFail($id)->update(['is_active' => false]);
        return $this->success(null, 'Price set to inactive.');
    }

    private function validatedData(Request $request): array
    {
        $validated = $request->validate([
            'product_id'        => 'nullable|exists:tbl_products,id',
            'pillar_id'         => 'nullable|exists:tbl_pillars,id',
                        'unit_price'        => 'required|numeric|min:0',
            'effective_from'    => 'required|date',
            'effective_to'      => 'nullable|date|after_or_equal:effective_from',
            'margin_limit'      => 'required|numeric|min:0|max:100',
            'discount_zds1_max' => 'required|numeric|min:0|max:100',
            'discount_zds2_max' => 'required|numeric|min:0|max:100',
            'discount_zds3_max' => 'required|numeric|min:0|max:100',
            'is_active'         => 'boolean',
            'notes'             => 'nullable|string|max:500',
        ]);

        validator($validated, [
            'product_id' => 'required|exists:tbl_products,id',
            'pillar_id'  => 'required|exists:tbl_pillars,id',
        ])->validate();

        return $validated;
    }

    public function upload(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $request->validate(['file' => 'required|file|mimes:xlsx,xls,csv|max:5120']);

        $rows = IOFactory::load($request->file('file')->getRealPath())->getActiveSheet()->toArray();
        $headerRow = array_shift($rows);
        $created = $updated = $skipped = 0; $errors = [];

        DB::transaction(function () use ($rows, $headerRow, &$created, &$updated, &$skipped, &$errors) {
            $cols = [];
            foreach ($headerRow as $i => $h) $cols[strtolower(trim($h ?? ''))] = $i;

            foreach ($rows as $ri => $row) {
                if (empty(array_filter($row))) { $skipped++; continue; }
                $productId = (int)trim($row[$cols['product_id'] ?? -1] ?? 0);
                $pillarId = (int)trim($row[$cols['pillar_id'] ?? -1] ?? 0);
                $unitPrice = (float)trim($row[$cols['unit_price'] ?? -1] ?? 0);
                $product = Product::find($productId);
                $pillar = Pillar::find($pillarId);

                if (!$product || !$pillar || !$unitPrice) {
                    $skipped++; $errors[] = 'Row '.($ri + 2).': valid product_id, pillar_id and unit_price are required.'; continue;
                }

                $data = [
                    'product_id'        => $product->id,
                    'pillar_id'         => $pillar->id,
                    'unit_price'        => $unitPrice,
                    'effective_from'    => trim($row[$cols['effective_from'] ?? -1] ?? '') ?: now()->toDateString(),
                    'effective_to'      => trim($row[$cols['effective_to'] ?? -1] ?? '') ?: null,
                    'margin_limit'      => (float)($row[$cols['margin_limit'] ?? -1] ?? 0),
                    'discount_zds1_max' => (float)($row[$cols['discount_zds1_max'] ?? -1] ?? 0),
                    'discount_zds2_max' => (float)($row[$cols['discount_zds2_max'] ?? -1] ?? 0),
                    'discount_zds3_max' => (float)($row[$cols['discount_zds3_max'] ?? -1] ?? 0),
                    'is_active'         => true,
                    'created_by'        => Auth::id(),
                ];

                $existing = ProductPrice::where('product_id', $product->id)->where('pillar_id', $pillar->id)->whereDate('effective_from', $data['effective_from'])->first();
                if ($existing) { $existing->update($data); $updated++; } else { ProductPrice::create($data); $created++; }
            }
        });

        return $this->success(compact('created', 'updated', 'skipped', 'errors'), "Import complete: {$created} created, {$updated} updated, {$skipped} skipped.");
    }

    public function template(): StreamedResponse
    {
        $headers = ['pillar_id','product_id','unit_price','effective_from','effective_to','margin_limit','discount_zds1_max','discount_zds2_max','discount_zds3_max'];
        return response()->streamDownload(function () use ($headers) {
            $out = fopen('php://output', 'w'); fputcsv($out, $headers); fputcsv($out, ['1','1','100.00',date('Y-m-d'),'','20','15','10','5']); fclose($out);
        }, 'price_template.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
