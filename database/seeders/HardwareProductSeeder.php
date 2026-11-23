<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class HardwareProductSeeder extends Seeder
{
    /**
     * Seed customer-ready hardware products.
     */
    public function run(): void
    {
        foreach ([
            ['sku' => 'HAND-001', 'name' => 'Claw hammer 16 oz', 'category' => 'Hand tools', 'description' => 'Balanced steel claw hammer for everyday repairs.', 'price' => 285, 'stock' => 18, 'previous_image' => 'claw-hammer.svg', 'image_url' => asset('images/products/claw-hammer.jpg')],
            ['sku' => 'POWER-001', 'name' => 'Cordless drill 12V', 'category' => 'Power tools', 'description' => 'Compact cordless drill for home and workshop projects.', 'price' => 2450, 'stock' => 7, 'previous_image' => 'cordless-drill.svg', 'image_url' => asset('images/products/cordless-drill.jpg')],
            ['sku' => 'BUILD-001', 'name' => 'Portland cement 40kg', 'category' => 'Building materials', 'description' => 'General-purpose cement for masonry and concrete work.', 'price' => 265, 'stock' => 32, 'previous_image' => 'cement-bag.svg', 'image_url' => asset('images/products/cement-bag.jpg')],
            ['sku' => 'FAST-001', 'name' => 'Wood screws, 100 pcs', 'category' => 'Fasteners', 'description' => 'Multipurpose wood screws for furniture and framing.', 'price' => 120, 'stock' => 24, 'previous_image' => 'wood-screws.svg', 'image_url' => asset('images/products/wood-screws.jpg')],
            ['sku' => 'PLUMB-001', 'name' => 'PVC pipe, 1/2 inch', 'category' => 'Plumbing', 'description' => 'Durable PVC pipe for common plumbing applications.', 'price' => 95, 'stock' => 15, 'previous_image' => 'pvc-pipe.svg', 'image_url' => asset('images/products/pvc-pipe.jpg')],
            ['sku' => 'BUILD-002', 'name' => 'Concrete hollow block', 'category' => 'Building materials', 'description' => 'Standard concrete block for walls and partitions.', 'price' => 18, 'stock' => 120, 'previous_image' => 'concrete-block.svg', 'image_url' => asset('images/products/concrete-block.jpg')],
            ['sku' => 'HAND-002', 'name' => 'Adjustable wrench 10 in', 'category' => 'Hand tools', 'description' => 'Adjustable jaw wrench for plumbing and general repairs.', 'price' => 390, 'stock' => 11, 'previous_image' => 'adjustable-wrench.svg', 'image_url' => asset('images/products/adjustable-wrench.jpg')],
            ['sku' => 'POWER-002', 'name' => 'Angle grinder 4 in', 'category' => 'Power tools', 'description' => 'Compact grinder for cutting and surface finishing.', 'price' => 1790, 'stock' => 5, 'previous_image' => 'angle-grinder.svg', 'image_url' => asset('images/products/angle-grinder.jpg')],
        ] as $product) {
            $previousImage = $product['previous_image'];
            unset($product['previous_image']);

            $record = Product::query()->firstOrCreate(
                ['sku' => $product['sku']],
                [...$product, 'is_active' => true],
            );

            if (
                $record->image_url === null
                || str_ends_with($record->image_url, '/images/products/'.$previousImage)
            ) {
                $record->update(['image_url' => $product['image_url']]);
            }
        }
    }
}
