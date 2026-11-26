<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Size;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class CatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with([
                'category:id,name',
                'subcategory:id,name',
                'variants.size:id,value',
            ])
            ->withSum('variants', 'quantity_available');

        // Неавторизованному пользователю доступен просмотр каталога без фильтров.
        // Маршрут публичный, поэтому токен Sanctum читаем вручную.
        if ($this->authenticatedUser($request)) {
            $this->applyFilters($query, $request);
        }

        $perPage = min(48, max(1, (int) $request->integer('per_page', 12)));
        $products = $query->paginate($perPage)->withQueryString();

        $products->getCollection()->transform(fn (Product $product) => $this->payload($product));

        return response()->json($products);
    }

    public function show(Product $product): JsonResponse
    {
        $product->load(['category:id,name', 'subcategory:id,name', 'variants.size:id,value'])
            ->loadSum('variants', 'quantity_available');

        return response()->json($this->payload($product, true));
    }

    public function filters(): JsonResponse
    {
        return response()->json([
            'categories' => Category::with('subcategories:id,category_id,name')
                ->get(['id', 'name']),
            'sizes' => Size::orderBy('value')->get(['id', 'value']),
        ]);
    }

    private function authenticatedUser(Request $request): ?User
    {
        if ($user = $request->user()) {
            return $user;
        }

        $token = $request->bearerToken();

        return $token ? PersonalAccessToken::findToken($token)?->tokenable : null;
    }

    private function applyFilters($query, Request $request): void
    {
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('description', 'ilike', "%{$search}%")
                    ->orWhere('production', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->integer('category'));
        }

        if ($request->filled('subcategory')) {
            $query->where('subcategory_id', $request->integer('subcategory'));
        }

        if ($request->filled('size')) {
            $query->whereHas('variants', fn ($q) => $q->where('size_id', $request->integer('size')));
        }

        if ($request->filled('min_price')) {
            $query->where('price', '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price', '<=', (float) $request->input('max_price'));
        }

        if ($request->boolean('low_stock')) {
            $query->whereRaw(
                '(SELECT COALESCE(SUM(quantity_available), 0) FROM product_variants WHERE product_variants.product_id = products.id) <= 3'
            );
        }

        match ($request->string('sort')->toString()) {
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            'name_desc' => $query->orderByDesc('name'),
            default => $query->orderBy('name'),
        };
    }

    private function payload(Product $product, bool $detailed = false): array
    {
        $data = [
            'id' => $product->id,
            'name' => $product->name,
            'production' => $product->production,
            'price' => (float) $product->price,
            'image_url' => $product->image_url,
            'category' => $product->category?->name,
            'subcategory' => $product->subcategory?->name,
            'total_stock' => $product->total_stock,
            'low_stock' => $product->low_stock,
            'sizes' => $product->variants->map(fn ($variant) => [
                'variant_id' => $variant->id,
                'size_id' => $variant->size_id,
                'value' => $variant->size?->value,
                'quantity' => (int) $variant->quantity_available,
            ])->filter(fn ($size) => $size['quantity'] > 0 || $detailed)->values(),
        ];

        if ($detailed) {
            $data['description'] = $product->description;
            $data['composition'] = $product->composition;
        }

        return $data;
    }
}
