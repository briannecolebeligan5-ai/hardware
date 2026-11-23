<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Products', [
            'products' => Product::query()->orderBy('name')->get(),
            'categories' => Product::query()->distinct()->orderBy('category')->pluck('category'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $product = Product::query()->create($this->validatedProduct($request));
            $actor = $request->user();
            $this->auditLogger->record(
                $actor instanceof User ? $actor : null,
                'product.created',
                $product,
            );
        });

        return back()->with('success', 'Product added to inventory.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product): void {
            $validated = $this->validatedProduct($request, $product);
            $product->update($validated);
            $actor = $request->user();
            $this->auditLogger->record(
                $actor instanceof User ? $actor : null,
                'product.updated',
                $product,
                ['fields_changed' => implode(',', array_keys($validated))],
            );
        });

        return back()->with('success', 'Inventory item updated.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product): void {
            $actor = $request->user();
            $this->auditLogger->record(
                $actor instanceof User ? $actor : null,
                'product.deleted',
                $product,
            );
            $product->delete();
        });

        return back()->with('success', 'Product removed from inventory.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedProduct(Request $request, ?Product $product = null): array
    {
        return $request->validate([
            'sku' => ['required', 'string', 'max:80', Rule::unique('products', 'sku')->ignore($product)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000000'],
            'image_url' => ['nullable', 'url', 'max:2048'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
