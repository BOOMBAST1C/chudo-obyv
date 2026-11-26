<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function createFromCart(User $user): Order
    {
        $cart = $user->cart()->firstOrCreate([]);
        $items = $cart->items()->get();

        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Корзина пуста.']);
        }

        $order = $this->createOrderWithItems(
            [
                'last_name' => $user->last_name,
                'first_name' => $user->first_name,
                'middle_name' => $user->middle_name,
            ],
            $items->map(fn ($item) => [
                'variant_id' => $item->product_variant_id,
                'quantity' => $item->quantity,
            ])->all(),
            $user,
            $user->id
        );

        $cart->items()->delete();

        return $order;
    }

    public function createManual(array $data, User $actor): Order
    {
        return $this->createOrderWithItems(
            [
                'last_name' => $data['customer_last_name'],
                'first_name' => $data['customer_first_name'],
                'middle_name' => $data['customer_middle_name'] ?? null,
            ],
            $data['items'],
            $actor,
            $data['user_id'] ?? null
        );
    }

    public function update(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data) {
            $total = (float) $order->total_amount;

            if (array_key_exists('items', $data)) {
                foreach ($order->items as $item) {
                    if ($item->product_variant_id) {
                        ProductVariant::whereKey($item->product_variant_id)
                            ->increment('quantity_available', $item->quantity);
                    }
                }

                $lines = $this->prepareLines($data['items']);

                foreach ($lines as $line) {
                    ProductVariant::whereKey($line['variant']->id)
                        ->decrement('quantity_available', $line['quantity']);
                }

                $order->items()->delete();
                foreach ($lines as $line) {
                    $this->createItem($order, $line);
                }

                $total = collect($lines)->sum(fn (array $line) => $line['quantity'] * $line['unit_price']);
            }

            $order->fill([
                'customer_last_name' => $data['customer_last_name'] ?? $order->customer_last_name,
                'customer_first_name' => $data['customer_first_name'] ?? $order->customer_first_name,
                'customer_middle_name' => array_key_exists('customer_middle_name', $data)
                    ? $data['customer_middle_name']
                    : $order->customer_middle_name,
                'status' => $data['status'] ?? $order->status,
                'user_id' => array_key_exists('user_id', $data) ? $data['user_id'] : $order->user_id,
                'total_amount' => round($total, 2),
            ]);
            $order->save();

            return $order->load('items');
        });
    }

    public function delete(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($order->items as $item) {
                if ($item->product_variant_id) {
                    ProductVariant::whereKey($item->product_variant_id)
                        ->increment('quantity_available', $item->quantity);
                }
            }

            $order->items()->delete();
            $order->delete();
        });
    }

    private function createOrderWithItems(array $customer, array $items, User $actor, ?int $userId): Order
    {
        return DB::transaction(function () use ($customer, $items, $actor, $userId) {
            $lines = $this->prepareLines($items);

            foreach ($lines as $line) {
                ProductVariant::whereKey($line['variant']->id)
                    ->decrement('quantity_available', $line['quantity']);
            }

            $total = collect($lines)->sum(fn (array $line) => $line['quantity'] * $line['unit_price']);

            $order = Order::create([
                'number' => ((int) (Order::max('number') ?? 0)) + 1,
                'order_date' => now(),
                'user_id' => $userId,
                'created_by' => $actor->id,
                'customer_last_name' => $customer['last_name'],
                'customer_first_name' => $customer['first_name'],
                'customer_middle_name' => $customer['middle_name'] ?? null,
                'total_amount' => round($total, 2),
                'status' => 'new',
            ]);

            foreach ($lines as $line) {
                $this->createItem($order, $line);
            }

            return $order->load('items');
        });
    }

    private function prepareLines(array $items): array
    {
        $merged = [];
        foreach ($items as $item) {
            $variantId = (int) ($item['variant_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);
            $merged[$variantId] = ($merged[$variantId] ?? 0) + $quantity;
        }

        if (empty($merged)) {
            throw ValidationException::withMessages(['items' => 'Добавьте хотя бы одну товарную позицию.']);
        }

        $variants = ProductVariant::with(['product', 'size'])
            ->whereIn('id', array_keys($merged))
            ->get()
            ->keyBy('id');

        $lines = [];
        foreach ($merged as $variantId => $quantity) {
            $variant = $variants->get($variantId);

            if (! $variant) {
                throw ValidationException::withMessages(['items' => "Товарная позиция #$variantId не найдена."]);
            }
            if ($quantity < 1) {
                throw ValidationException::withMessages(['items' => 'Количество должно быть не менее 1.']);
            }
            if ($variant->quantity_available < $quantity) {
                $name = $variant->product->name;
                $size = $variant->size->value;
                throw ValidationException::withMessages([
                    'items' => "Недостаточно товара «$name» размера $size: доступно $variant->quantity_available.",
                ]);
            }

            $lines[] = [
                'variant' => $variant,
                'quantity' => $quantity,
                'unit_price' => (float) $variant->product->price,
            ];
        }

        return $lines;
    }

    private function createItem(Order $order, array $line): void
    {
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $line['variant']->product_id,
            'size_id' => $line['variant']->size_id,
            'product_variant_id' => $line['variant']->id,
            'product_name' => $line['variant']->product->name,
            'size_value' => $line['variant']->size->value,
            'quantity' => $line['quantity'],
            'unit_price' => $line['unit_price'],
            'line_total' => round($line['quantity'] * $line['unit_price'], 2),
        ]);
    }
}
