<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\Subcategory;
use App\Support\ImportsXlsx;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    use ImportsXlsx;

    public function run(): void
    {
        $this->seedSizes();
        $this->seedProducts();
        $this->seedStock();
    }

    private function seedSizes(): void
    {
        foreach ($this->importRows('Sizes_import.xlsx') as $row) {
            $value = $this->normalizeText($row['Размер'] ?? null);
            if ($value !== '') {
                Size::firstOrCreate(['value' => $value]);
            }
        }
    }

    private function seedProducts(): void
    {
        foreach ($this->importRows('Products_import.xlsx') as $row) {
            $name = $this->normalizeText($row['Наименование товара'] ?? null);
            if ($name === '') {
                continue;
            }

            $production = $this->normalizeText($row['Производство'] ?? null);
            $category = Category::firstOrCreate(['name' => $this->normalizeText($row['Категория'] ?? null)]);
            $subcategory = Subcategory::firstOrCreate([
                'category_id' => $category->id,
                'name' => $this->normalizeText($row['Подкатегория'] ?? null),
            ]);

            $imageFile = $this->normalizeText($row['Изображение'] ?? null);
            $imagePath = 'images/products/'.$imageFile;
            if (! file_exists(public_path($imagePath))) {
                $imagePath = 'images/logo.png';
            }

            Product::firstOrCreate(
                ['name' => $name, 'production' => $production],
                [
                    'category_id' => $category->id,
                    'subcategory_id' => $subcategory->id,
                    'image_path' => $imagePath,
                    'description' => $row['Описание'] ?? null,
                    'composition' => $row['Состав'] ?? null,
                    'price' => (float) str_replace(',', '.', (string) ($row['Цена'] ?? 0)),
                ]
            );
        }
    }

    private function seedStock(): void
    {
        foreach ($this->importRows('Stock_Items_import.xlsx') as $row) {
            $product = $this->findProduct($row['Наименование товара'] ?? null, $row['Производство'] ?? null);
            $size = Size::where('value', $this->normalizeText($row['Размер'] ?? null))->first();

            if (! $product || ! $size) {
                continue;
            }

            ProductVariant::updateOrCreate(
                ['product_id' => $product->id, 'size_id' => $size->id],
                ['quantity_available' => max(0, (int) ($row['Количество доступное для заказа'] ?? 0))]
            );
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
}
