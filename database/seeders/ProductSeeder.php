<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed the demo catalog. Safe to run on every container start.
     */
    public function run(): void
    {
        $products = [
            ['name' => 'Aero mechanical keyboard', 'price' => 129.00, 'featured' => true],
            ['name' => 'Pulse wireless mouse', 'price' => 79.00, 'featured' => true],
            ['name' => 'Nimbus 27" monitor', 'price' => 349.00, 'featured' => true],
            ['name' => 'Flux USB-C hub', 'price' => 59.00, 'featured' => true],
            ['name' => 'Echo noise-cancelling headphones', 'price' => 249.00, 'featured' => true],
            ['name' => 'Orbit laptop stand', 'price' => 45.00, 'featured' => true],
            ['name' => 'Beacon desk lamp', 'price' => 39.00, 'featured' => true],
            ['name' => 'Drift ergonomic chair', 'price' => 499.00, 'featured' => true],
            ['name' => 'Cable organizer kit', 'price' => 19.00, 'featured' => false],
            ['name' => 'Webcam privacy shutter', 'price' => 12.00, 'featured' => false],
        ];

        foreach ($products as $product) {
            Product::updateOrCreate(
                ['name' => $product['name']],
                $product,
            );
        }
    }
}
