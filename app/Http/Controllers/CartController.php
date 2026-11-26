<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json($this->payload($this->cartFor($request)));
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $cart = $this->cartFor($request);
        $variant = ProductVariant::findOrFail($data['variant_id']);
        $quantity = (int) ($data['quantity'] ?? 1);
        $existing = $cart->items()->where('product_variant_id', $variant->id)->first();
        $desired = ($existing?->quantity ?? 0) + $quantity;

        if ($desired > $variant->quantity_available) {
            throw ValidationException::withMessages([
                'quantity' => "Доступно только {$variant->quantity_available} шт.",
            ]);
        }

        $cart->items()->updateOrCreate(
            ['product_variant_id' => $variant->id],
            ['quantity' => $desired]
        );

        return response()->json($this->payload($cart->fresh()));
    }

    public function update(Request $request, int $itemId): JsonResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1']]);
        $cart = $this->cartFor($request);
        $item = $this->findItem($cart, $itemId);

        if ($data['quantity'] > $item->variant->quantity_available) {
            throw ValidationException::withMessages([
                'quantity' => "Доступно только {$item->variant->quantity_available} шт.",
            ]);
        }

        $item->update(['quantity' => $data['quantity']]);

        return response()->json($this->payload($cart->fresh()));
    }

    public function destroy(Request $request, int $itemId): JsonResponse
    {
        $cart = $this->cartFor($request);
        $this->findItem($cart, $itemId)->delete();

        return response()->json($this->payload($cart->fresh()));
    }

    public function clear(Request $request): JsonResponse
    {
        $this->cartFor($request)->items()->delete();

        return response()->json(['message' => 'Корзина очищена.']);
    }

    public function checkout(Request $request): JsonResponse
    {
        $order = $this->orders->createFromCart($request->user());

        return response()->json(['order' => $this->orderPayload($order)], 201);
    }

    private function cartFor(Request $request): Cart
    {
        return $request->user()->cart()->firstOrCreate([]);
    }

    private function findItem(Cart $cart, int $itemId): CartItem
    {
        return $cart->items()->whereKey($itemId)->firstOrFail();
    }

    private function payload(Cart $cart): array
    {
        $cart->load('items.variant.product', 'items.variant.size');

        return [
            'items' => $cart->items->map(fn (CartItem $item) => [
                'id' => $item->id,
                'variant_id' => $item->product_variant_id,
                'quantity' => $item->quantity,
                'name' => $item->product?->name,
                'image_url' => $item->product?->image_url,
                'size' => $item->size?->value,
                'unit_price' => $item->unit_price,
                'line_total' => $item->line_total,
                'available' => (int) ($item->variant?->quantity_available ?? 0),
            ])->values(),
            'total' => $cart->total,
            'count' => $cart->items->count(),
        ];
    }

    private function orderPayload($order): array
    {
        return [
            'id' => $order->id,
            'number' => $order->number,
            'order_date' => $order->order_date?->toISOString(),
            'customer_full_name' => $order->customer_full_name,
            'total_amount' => (float) $order->total_amount,
            'status' => $order->status,
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'size_value' => $item->size_value,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ]),
        ];
    }
}
