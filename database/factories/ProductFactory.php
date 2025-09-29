<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Product;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        $productNames = [
            'Lampu Meja', 'Kursi Lipat', 'Meja Kayu', 'Tas Ransel',
            'Sepatu Olahraga', 'Botol Minum', 'Buku Catatan', 'Jam Dinding'
        ];

        $name = $this->faker->randomElement($productNames);
        $description = $this->faker->sentence(8);
        $price = $this->faker->randomFloat(2, 10000, 500000);
        $stock = $this->faker->numberBetween(1, 100);

        return [
            'id' => (string) Str::uuid(),
            'name' => $name,
            'description' => $description,
            'price' => $price,
            'stock' => $stock,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
