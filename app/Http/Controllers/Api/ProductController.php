<?php

namespace App\Http\Controllers\Api;

use App\Models\Product;
use App\Models\Pillar;
use App\Models\ProductPrice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ProductController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $products = Product::with('activePrice')
            ->when($request->search, fn($q) =>
                $q->where('material_code',        'like', "%{$request->search}%")
                  ->orWhere('material_description','like', "%{$request->search}%")
                  ->orWhere('brand',               'like', "%{$request->search}%"))
            ->when($request->category, fn($q) => $q->where('category', $request->category))
            ->orderBy('material_code')
            ->paginate(min((int)($request->per_page ?? 20), 100));

        return $this->paginated($products);
    }

    /* GET /api/products/search?q=...&pillar=20  — for autocomplete in sales doc */
    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => 'required|string|min:1']);
        $q = trim($request->q);

        $products = Product::where('is_active', true)
            ->where(fn($query) =>
                $query->where('material_code',        'like', "%{$q}%")
                      ->orWhere('material_description','like', "%{$q}%"))
            ->select('id', 'material_code', 'material_description', 'unit_of_measure', 'brand')
            ->limit(10)
            ->get();

        // Optionally attach price for the given pillar
        if ($request->pillar) {
            $products = $products->map(function ($p) use ($request) {
                $pillar = Pillar::where('pillar_number', (string)$request->pillar)->first();
                $price = $pillar ? ProductPrice::where('product_id', $p->id)
                    ->where('pillar_id', $pillar->id)
                    ->where('is_active', true)
                    ->first() : null;
                $p->unit_price = $price?->unit_price;
                return $p;
            });
        }

        return $this->success($products);
    }

    public function show(int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        $product = Product::with(['prices'])->findOrFail($id);
        return $this->success($product);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $data = $request->validate([
            'material_code'        => 'required|string|max:50|unique:tbl_products,material_code',
            'material_description' => 'required|string|max:255',
            'brand'                => 'required|string|max:100',
            'category'             => 'nullable|string|max:100',
            'unit_of_measure'      => 'required|string|max:10',
            'storage_location'     => 'nullable|string|max:20',
            'is_active'            => 'boolean',
            'notes'                => 'nullable|string|max:500',
        ]);

        $product = Product::create($data);
        return $this->success($product, 'Product created.', 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);

        $product = Product::findOrFail($id);

        $data = $request->validate([
            'material_code'        => "required|string|max:50|unique:tbl_products,material_code,{$id}",
            'material_description' => 'required|string|max:255',
            'brand'                => 'required|string|max:100',
            'category'             => 'nullable|string|max:100',
            'unit_of_measure'      => 'required|string|max:10',
            'storage_location'     => 'nullable|string|max:20',
            'is_active'            => 'boolean',
            'notes'                => 'nullable|string|max:500',
        ]);

        $product->update($data);
        return $this->success($product, 'Product updated.');
    }

    public function destroy(int $id): JsonResponse
    {
        abort_unless(Auth::user()->isAdmin(), 403);
        Product::findOrFail($id)->update(['is_active' => false]);
        return $this->success(null, 'Product deleted.');
    }
}
