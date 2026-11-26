<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Support\ImportsXlsx;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    use ImportsXlsx;

    public function run(): void
    {
        $usersByFio = User::all()->keyBy(fn (User $user) => $user->full_name);
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $groups = collect($this->importRows('Orders_import.xlsx'))
            ->groupBy(fn (array $row) => $this->normalizeText($row['Номер заказа'] ?? null));

        foreach ($groups as $number => $rows) {
            if ($number === '') {
                continue;
            }

            $first = $rows->first();
            $fio = $this->normalizeText($first['ФИО'] ?? null);
            [$lastName, $firstName, $middleName] = $this->splitFio($fio);

            $lines = [];
            $total = 0;

            foreach ($rows as $row) {
                $product = $this->findProduct($row['Наименование товара'] ?? null, $row['Производство'] ?? null);
                $size = Size::where('value', $this->normalizeText($row['Размер'] ?? null))->first();

                if (! $product || ! $size) {
                    continue;
                }

                $variant = ProductVariant::where('product_id', $product->id)
                    ->where('size_id', $size->id)
                    ->first();
                $quantity = max(1, (int) ($row['Количество'] ?? 1));
                $unitPrice = (float) str_replace(',', '.', (string) ($row['Цена за единицу'] ?? $product->price));
                $lineTotal = round($quantity * $unitPrice, 2);
                $total += $lineTotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'size_id' => $size->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'size_value' => $size->value,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $order = Order::updateOrCreate(['number' => (int) $number], [
                'order_date' => $this->excelDate($first['Дата заказа'] ?? null).' 12:00:00',
                'user_id' => $usersByFio->get($fio)?->id,
                'created_by' => $admin?->id,
                'customer_last_name' => $lastName,
                'customer_first_name' => $firstName,
                'customer_middle_name' => $middleName,
                'total_amount' => round($total, 2),
                'status' => 'new',
            ]);

            $order->items()->delete();
            foreach ($lines as $line) {
                $order->items()->create($line);
            }
        }
    }

    private function findProduct(mixed $name, mixed $production): ?Product
    {
        $name = $this->normalizeText($name);
        $production = $this->normalizeText($production);

        $query = Product::where('production', $production);

        return (clone $query)->where('name', $name)->first()
            ?? (clone $query)->where('name', 'like', $name.'%')->first()
            ?? (clone $query)->where('name', 'like', '%'.$name.'%')->first();
    }

    private function splitFio(string $fio): array
    {
        $parts = preg_split('/\s+/u', $fio) ?: [];

        return [
            $parts[0] ?? '',
            $parts[1] ?? '',
            isset($parts[2]) ? implode(' ', array_slice($parts, 2)) : null,
        ];
    }
}
