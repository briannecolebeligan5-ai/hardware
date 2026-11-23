<?php

namespace Database\Seeders;

<<<<<<< HEAD
=======
use App\Models\Product;
>>>>>>> 2f69df1bd05cb22bbc35f51210491c91039f0121
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

<<<<<<< HEAD
        $this->call(HardwareProductSeeder::class);
=======
        foreach ([
            ['sku' => 'HAND-001', 'name' => 'Claw hammer 16 oz', 'category' => 'Hand tools', 'description' => 'Balanced steel claw hammer for everyday repairs.', 'price' => 285, 'stock' => 18],
            ['sku' => 'POWER-001', 'name' => 'Cordless drill 12V', 'category' => 'Power tools', 'description' => 'Compact cordless drill for home and workshop projects.', 'price' => 2450, 'stock' => 7],
            ['sku' => 'BUILD-001', 'name' => 'Portland cement 40kg', 'category' => 'Building materials', 'description' => 'General-purpose cement for masonry and concrete work.', 'price' => 265, 'stock' => 32],
            ['sku' => 'FAST-001', 'name' => 'Wood screws, 100 pcs', 'category' => 'Fasteners', 'description' => 'Multipurpose wood screws for furniture and framing.', 'price' => 120, 'stock' => 24],
            ['sku' => 'PLUMB-001', 'name' => 'PVC pipe, 1/2 inch', 'category' => 'Plumbing', 'description' => 'Durable PVC pipe for common plumbing applications.', 'price' => 95, 'stock' => 15],
            ['sku' => 'BUILD-002', 'name' => 'Concrete hollow block', 'category' => 'Building materials', 'description' => 'Standard concrete block for walls and partitions.', 'price' => 18, 'stock' => 120],
            ['sku' => 'HAND-002', 'name' => 'Adjustable wrench 10 in', 'category' => 'Hand tools', 'description' => 'Adjustable jaw wrench for plumbing and general repairs.', 'price' => 390, 'stock' => 11],
            ['sku' => 'POWER-002', 'name' => 'Angle grinder 4 in', 'category' => 'Power tools', 'description' => 'Compact grinder for cutting and surface finishing.', 'price' => 1790, 'stock' => 5],
        ] as $product) {
            Product::query()->firstOrCreate(
                ['sku' => $product['sku']],
                [...$product, 'is_active' => true],
            );
        }
>>>>>>> 2f69df1bd05cb22bbc35f51210491c91039f0121
    }
}
