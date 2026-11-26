<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    private const STATUSES = ['new', 'processing', 'completed', 'cancelled'];

    public function __construct(private readonly OrderService $orders)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::withCount('items');

        if (! $user->isStaff()) {
            $query->where('user_id', $user->id);
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('number', 'ilike', "%{$search}%")
                    ->orWhereRaw(
                        "concat(customer_last_name, ' ', customer_first_name, ' ', COALESCE(customer_middle_name, '')) ilike ?",
                        ["%{$search}%"]
                    );
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->input('date_to'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        $orders = $query->orderByDesc('order_date')->orderByDesc('id')
            ->paginate(min(48, max(1, (int) $request->integer('per_page', 12))))
            ->withQueryString();

        $orders->getCollection()->transform(fn (Order $order) => [
            'id' => $order->id,
            'number' => $order->number,
            'order_date' => $order->order_date?->toISOString(),
            'customer_full_name' => $order->customer_full_name,
            'total_amount' => (float) $order->total_amount,
            'status' => $order->status,
            'items_count' => $order->items_count,
        ]);

        return response()->json($orders);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->ensureCanViewOrder($request->user(), $order);

        return response()->json([
            'id' => $order->id,
            'number' => $order->number,
            'order_date' => $order->order_date?->toISOString(),
            'customer_full_name' => $order->customer_full_name,
            'customer_last_name' => $order->customer_last_name,
            'customer_first_name' => $order->customer_first_name,
            'customer_middle_name' => $order->customer_middle_name,
            'user_id' => $order->user_id,
            'total_amount' => (float) $order->total_amount,
            'status' => $order->status,
            'created_by' => $order->created_by,
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'product_name' => $item->product_name,
                'size_value' => $item->size_value,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureStaff($request->user());

        $data = $request->validate([
            'customer_last_name' => ['required', 'string', 'max:255'],
            'customer_first_name' => ['required', 'string', 'max:255'],
            'customer_middle_name' => ['nullable', 'string', 'max:255'],
            'user_id' => ['nullable', 'exists:users,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);

        $order = $this->orders->createManual($data, $request->user());

        return response()->json(['order' => $this->payload($order)], 201);
    }

    public function update(Request $request, Order $order): JsonResponse
    {
        $this->ensureAdmin($request->user());

        $data = $request->validate([
            'customer_last_name' => ['sometimes', 'required', 'string', 'max:255'],
            'customer_first_name' => ['sometimes', 'required', 'string', 'max:255'],
            'customer_middle_name' => ['nullable', 'string', 'max:255'],
            'user_id' => ['nullable', 'exists:users,id'],
            'status' => ['sometimes', 'in:'.implode(',', self::STATUSES)],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.variant_id' => ['required_with:items', 'integer', 'exists:product_variants,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
        ]);

        $order = $this->orders->update($order, $data);

        return response()->json(['order' => $this->payload($order)]);
    }

    public function destroy(Request $request, Order $order): JsonResponse
    {
        $this->ensureStaff($request->user());
        $this->orders->delete($order);

        return response()->json(['message' => 'Заказ удалён.']);
    }

    private function payload(Order $order): array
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
                'product_variant_id' => $item->product_variant_id,
                'product_name' => $item->product_name,
                'size_value' => $item->size_value,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'line_total' => (float) $item->line_total,
            ]),
        ];
    }
}
