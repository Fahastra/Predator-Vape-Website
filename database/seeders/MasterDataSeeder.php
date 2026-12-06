<?php

namespace Database\Seeders;

use App\Enums\AdjustmentReason;
use App\Enums\BatchStatus;
use App\Enums\ExpiryAlertTier;
use App\Enums\MovementType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Device', 'default_has_expiry' => false, 'description' => 'Mod, pod kit, dan perangkat utama vape (non-kedaluwarsa).'],
            ['name' => 'Liquid', 'default_has_expiry' => true, 'description' => 'E-liquid freebase & saltnic dengan masa simpan terbatas (FEFO).'],
            ['name' => 'Pod', 'default_has_expiry' => false, 'description' => 'Pod system dan prefilled closed-pod (flag has_expiry dapat diatur per produk).'],
            ['name' => 'Coil', 'default_has_expiry' => false, 'description' => 'Replacement coil OCC / mesh / prebuilt coil.'],
            ['name' => 'Kapas', 'default_has_expiry' => false, 'description' => 'Kapas organik vape untuk RDA/RTA/RBA.'],
            ['name' => 'Cartridge', 'default_has_expiry' => false, 'description' => 'Cartridge refillable kosong maupun prefilled pod cartridge.'],
        ];

        $categoryMap = [];
        foreach ($categories as $item) {
            $category = Category::updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'name' => $item['name'],
                    'default_has_expiry' => $item['default_has_expiry'],
                    'description' => $item['description'],
                ],
            );
            $categoryMap[$item['name']] = $category;
        }

        $brands = [
            ['name' => 'Foom', 'description' => 'Brand e-liquid saltnic & pod lokal populer.'],
            ['name' => 'Oxva', 'description' => 'Produsen pod system seri Xlim & cartridge.'],
            ['name' => 'Vaporesso', 'description' => 'Produsen device, pod, dan GTX coil.'],
            ['name' => 'Uwell', 'description' => 'Produsen seri Caliburn pod & cartridge.'],
            ['name' => 'Cotton Bacon', 'description' => 'Kapas organik premium untuk rebuildable atomizer.'],
            ['name' => 'Relx', 'description' => 'Closed-pod system & prefilled pod cartridge.'],
        ];

        $brandMap = [];
        foreach ($brands as $item) {
            $brand = Brand::updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'name' => $item['name'],
                    'description' => $item['description'],
                ],
            );
            $brandMap[$item['name']] = $brand;
        }

        Supplier::updateOrCreate(
            ['code' => 'SUP-0001'],
            [
                'name' => 'PT Nusantara Vapor Distribusi',
                'contact_person' => 'Budi Santoso',
                'phone' => '081122334455',
                'email' => 'order@nusantaravapor.test',
                'address' => 'Kawasan Industri Jababeka Blok C-12, Bekasi',
                'notes' => 'Distributor resmi e-liquid & prefilled pod.',
                'is_active' => true,
            ],
        );

        Supplier::updateOrCreate(
            ['code' => 'SUP-0002'],
            [
                'name' => 'CV Cloud Hardware Indonesia',
                'contact_person' => 'Dewi Lestari',
                'phone' => '081199887766',
                'email' => 'sales@cloudhardware.test',
                'address' => 'Jl. Mangga Dua Raya No. 88, Jakarta Pusat',
                'notes' => 'Pemasok device, coil, kapas, dan cartridge.',
                'is_active' => true,
            ],
        );

        Customer::updateOrCreate(
            ['code' => 'CUST-0002'],
            [
                'name' => 'Dimas Nugroho',
                'phone' => '081355443322',
                'email' => 'dimas@example.test',
                'address' => 'Jl. HR Bunyamin No. 19, Purwokerto',
                'notes' => 'Pelanggan walk-in reguler.',
                'is_active' => true,
            ],
        );

        $productsData = [
            [
                'sku' => 'LIQ-FOOM-IB30',
                'barcode' => '8990001000011',
                'category' => 'Liquid',
                'brand' => 'Foom',
                'name' => 'Foom Iced Berry 30ml',
                'product_type' => 'Saltnic',
                'variant' => 'Iced Berry 30mg / 30ml',
                'has_expiry' => true,
                'buy_price' => 75000,
                'sell_price' => 110000,
                'min_stock_threshold' => 5,
                'notes' => 'Best seller saltnic dingin rasa berry.',
            ],
            [
                'sku' => 'LIQ-FOOM-SC60',
                'barcode' => '8990001000028',
                'category' => 'Liquid',
                'brand' => 'Foom',
                'name' => 'Foom Creamy Strawberry 60ml',
                'product_type' => 'Freebase',
                'variant' => 'Strawberry Cream 3mg / 60ml',
                'has_expiry' => true,
                'buy_price' => 95000,
                'sell_price' => 140000,
                'min_stock_threshold' => 4,
                'notes' => 'Freebase creamy favorit pengguna mod.',
            ],
            [
                'sku' => 'POD-RELX-MP01',
                'barcode' => '8990001000035',
                'category' => 'Pod',
                'brand' => 'Relx',
                'name' => 'Relx Pod Pro Menthol Plus',
                'product_type' => 'Prefilled Pod',
                'variant' => 'Menthol Plus 3% / 1.9ml',
                'has_expiry' => true,
                'buy_price' => 38000,
                'sell_price' => 55000,
                'min_stock_threshold' => 6,
                'notes' => 'Prefilled pod berisi liquid — override has_expiry = true.',
            ],
            [
                'sku' => 'DEV-OXVA-XP2',
                'barcode' => '8990001000042',
                'category' => 'Device',
                'brand' => 'Oxva',
                'name' => 'Oxva Xlim Pro 2 Kit',
                'product_type' => 'Pod System',
                'variant' => 'Black Carbon 1300mAh',
                'has_expiry' => false,
                'buy_price' => 235000,
                'sell_price' => 310000,
                'min_stock_threshold' => 3,
                'notes' => 'Garansi distributor resmi 3 bulan.',
            ],
            [
                'sku' => 'COI-VAP-GTX06',
                'barcode' => '8990001000059',
                'category' => 'Coil',
                'brand' => 'Vaporesso',
                'name' => 'Vaporesso GTX Mesh Coil',
                'product_type' => 'Mesh Coil',
                'variant' => '0.6 Ohm (20-30W)',
                'has_expiry' => false,
                'buy_price' => 24000,
                'sell_price' => 38000,
                'min_stock_threshold' => 10,
                'notes' => 'Harga per pcs (1 box isi 5 pcs).',
            ],
            [
                'sku' => 'KAP-CB-PRIME',
                'barcode' => '8990001000066',
                'category' => 'Kapas',
                'brand' => 'Cotton Bacon',
                'name' => 'Cotton Bacon Prime',
                'product_type' => 'Organic Cotton',
                'variant' => '10 Strips / Pack',
                'has_expiry' => false,
                'buy_price' => 35000,
                'sell_price' => 55000,
                'min_stock_threshold' => 8,
                'notes' => 'Daya serap cepat untuk RDA dan RTA.',
            ],
            [
                'sku' => 'CRT-OXVA-V308',
                'barcode' => '8990001000073',
                'category' => 'Cartridge',
                'brand' => 'Oxva',
                'name' => 'Oxva Xlim V3 Top Fill Cartridge',
                'product_type' => 'Refillable Cartridge',
                'variant' => '0.8 Ohm (2ml)',
                'has_expiry' => false,
                'buy_price' => 26000,
                'sell_price' => 40000,
                'min_stock_threshold' => 10,
                'notes' => 'Cartridge kosong isi ulang — non-kedaluwarsa.',
            ],
        ];

        $productMap = [];
        foreach ($productsData as $data) {
            $product = Product::updateOrCreate(
                ['sku' => $data['sku']],
                [
                    'barcode' => $data['barcode'],
                    'category_id' => $categoryMap[$data['category']]->id,
                    'brand_id' => $brandMap[$data['brand']]->id,
                    'name' => $data['name'],
                    'product_type' => $data['product_type'],
                    'variant' => $data['variant'],
                    'has_expiry' => $data['has_expiry'],
                    'buy_price' => $data['buy_price'],
                    'sell_price' => $data['sell_price'],
                    'min_stock_threshold' => $data['min_stock_threshold'],
                    'notes' => $data['notes'],
                    'is_active' => true,
                ],
            );
            $productMap[$data['sku']] = $product;
        }

        $admin = User::where('email', 'admin@vapevault.test')->first();
        if (! $admin || ProductBatch::query()->exists()) {
            return;
        }

        $today = Carbon::today('Asia/Jakarta');

        $initialBatches = [
            // Liquid dengan 2 batch: 1 mendekati expired (<= 6 bulan), 1 aman (> 6 bulan)
            [
                'product' => $productMap['LIQ-FOOM-IB30'],
                'batch_code' => 'BCH-INIT-IB30-A',
                'expired_date' => $today->copy()->addDays(75),
                'qty' => 6,
                'unit_cost' => 72000,
                'received_at' => $today->copy()->subDays(90),
                'status' => BatchStatus::Active,
                'alert_tier' => ExpiryAlertTier::ThreeMonths,
            ],
            [
                'product' => $productMap['LIQ-FOOM-IB30'],
                'batch_code' => 'BCH-INIT-IB30-B',
                'expired_date' => $today->copy()->addMonths(10),
                'qty' => 12,
                'unit_cost' => 75000,
                'received_at' => $today->copy()->subDays(15),
                'status' => BatchStatus::Active,
                'alert_tier' => ExpiryAlertTier::None,
            ],
            // Liquid dengan 1 batch aktif dan 1 batch sudah expired (harus terblokir & tidak muncul di stok pelanggan)
            [
                'product' => $productMap['LIQ-FOOM-SC60'],
                'batch_code' => 'BCH-INIT-SC60-EXP',
                'expired_date' => $today->copy()->subDays(5),
                'qty' => 2,
                'unit_cost' => 90000,
                'received_at' => $today->copy()->subMonths(12),
                'status' => BatchStatus::Expired,
                'alert_tier' => ExpiryAlertTier::Expired,
            ],
            [
                'product' => $productMap['LIQ-FOOM-SC60'],
                'batch_code' => 'BCH-INIT-SC60-A',
                'expired_date' => $today->copy()->addDays(140),
                'qty' => 8,
                'unit_cost' => 95000,
                'received_at' => $today->copy()->subDays(30),
                'status' => BatchStatus::Active,
                'alert_tier' => ExpiryAlertTier::SixMonths,
            ],
            // Prefilled Pod (expiring)
            [
                'product' => $productMap['POD-RELX-MP01'],
                'batch_code' => 'BCH-INIT-RELX-A',
                'expired_date' => $today->copy()->addDays(25),
                'qty' => 9,
                'unit_cost' => 38000,
                'received_at' => $today->copy()->subDays(60),
                'status' => BatchStatus::Active,
                'alert_tier' => ExpiryAlertTier::OneMonth,
            ],
            // Non-expiring items (FIFO)
            [
                'product' => $productMap['DEV-OXVA-XP2'],
                'batch_code' => 'BCH-INIT-XP2-A',
                'expired_date' => null,
                'qty' => 5,
                'unit_cost' => 235000,
                'received_at' => $today->copy()->subDays(20),
                'status' => BatchStatus::Active,
                'alert_tier' => ExpiryAlertTier::None,
            ],
            [
                'product' => $productMap['COI-VAP-GTX06'],
                'batch_code' => 'BCH-INIT-GTX06-A',
                'expired_date' => null,
                'qty' => 25,
                'unit_cost' => 24000,
                'received_at' => $today->copy()->subDays(25),
                'status' => BatchStatus::Active,
                'alert_tier' => ExpiryAlertTier::None,
            ],
            [
                'product' => $productMap['KAP-CB-PRIME'],
                'batch_code' => 'BCH-INIT-CBP-A',
                'expired_date' => null,
                'qty' => 15,
                'unit_cost' => 35000,
                'received_at' => $today->copy()->subDays(18),
                'status' => BatchStatus::Active,
                'alert_tier' => ExpiryAlertTier::None,
            ],
            [
                'product' => $productMap['CRT-OXVA-V308'],
                'batch_code' => 'BCH-INIT-V308-A',
                'expired_date' => null,
                'qty' => 18,
                'unit_cost' => 26000,
                'received_at' => $today->copy()->subDays(10),
                'status' => BatchStatus::Active,
                'alert_tier' => ExpiryAlertTier::None,
            ],
        ];

        $seq = 1;
        foreach ($initialBatches as $row) {
            $batch = ProductBatch::create([
                'product_id' => $row['product']->id,
                'purchase_item_id' => null,
                'batch_code' => $row['batch_code'],
                'expired_date' => $row['expired_date'],
                'qty_initial' => $row['qty'],
                'qty_remaining' => $row['qty'],
                'unit_cost' => $row['unit_cost'],
                'received_at' => $row['received_at'],
                'status' => $row['status'],
                'last_alert_tier' => $row['alert_tier'],
            ]);

            $adjustment = StockAdjustment::create([
                'adjustment_number' => sprintf('ADJ-INIT-%04d', $seq++),
                'product_batch_id' => $batch->id,
                'reason_type' => AdjustmentReason::InitialStock,
                'qty_adjusted' => $row['qty'],
                'cost_impact' => $row['qty'] * $row['unit_cost'],
                'user_id' => $admin->id,
                'notes' => 'Saldo awal stok hasil migrasi awal sistem.',
            ]);

            StockMovement::create([
                'product_id' => $row['product']->id,
                'product_batch_id' => $batch->id,
                'type' => MovementType::AdjustmentIn,
                'qty_change' => $row['qty'],
                'qty_before' => 0,
                'qty_after' => $row['qty'],
                'unit_cost' => $row['unit_cost'],
                'reference_type' => StockAdjustment::class,
                'reference_id' => $adjustment->id,
                'user_id' => $admin->id,
                'notes' => 'Saldo awal migrasi stok toko.',
                'created_at' => $row['received_at'],
            ]);
        }
    }
}
