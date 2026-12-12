<?php

namespace Database\Seeders;

use App\Modules\Catalog\Enums\ProductType;
use App\Modules\Catalog\Models\Banner;
use App\Modules\Catalog\Models\Brand;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Real-world catalog: 24 products across 7 LPG brands (refills, new packages, stoves, regulators & pipes). */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $brandNames = [
            'Bashundhara LP Gas',
            'Omera LPG',
            'LAUGFS Gas',
            'Totalgaz',
            'Jamuna Gas',
            'Fresh LPG (Meghna Group of Industries)',
            'BM LP Gas',
        ];

        $brands = collect($brandNames)->mapWithKeys(fn (string $name) => [
            $name => Brand::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name]),
        ]);

        $products = [];
        $sort = 0;

        // 1. Refill Cylinders (Main Business) — 11 products across all 7 brands
        $refillPrices = [
            'Bashundhara LP Gas' => 1450,
            'Omera LPG' => 1450,
            'LAUGFS Gas' => 1460,
            'Totalgaz' => 1470,
            'Jamuna Gas' => 1440,
            'Fresh LPG (Meghna Group of Industries)' => 1440,
            'BM LP Gas' => 1430,
        ];

        foreach ($brands as $name => $brand) {
            $products[] = [
                $brand->id,
                ProductType::Refill,
                '12 kg Refill Cylinder',
                12,
                $refillPrices[$name] ?? 1450,
                'Exchange your empty 12 kg cylinder for a factory-sealed full cylinder.',
                $sort++,
            ];
        }

        $products[] = [$brands['Bashundhara LP Gas']->id, ProductType::Refill, '35 kg Commercial Refill', 35, 4250, 'Commercial 35 kg refill for restaurants & catering.', $sort++];
        $products[] = [$brands['Omera LPG']->id, ProductType::Refill, '35 kg Commercial Refill', 35, 4220, 'Heavy-duty 35 kg commercial LPG cylinder refill.', $sort++];
        $products[] = [$brands['Omera LPG']->id, ProductType::Refill, '45 kg Commercial Refill', 45, 5450, 'Large 45 kg commercial LPG refill.', $sort++];
        $products[] = [$brands['Jamuna Gas']->id, ProductType::Refill, '45 kg Commercial Refill', 45, 5400, 'High-capacity 45 kg cylinder refill.', $sort++];

        // 2. New Gas Cylinder Packages (Cylinder + Gas + Regulator) — 7 products (all 7 brands)
        $packagePrices = [
            'Bashundhara LP Gas' => 3850,
            'Omera LPG' => 3850,
            'LAUGFS Gas' => 3890,
            'Totalgaz' => 3900,
            'Jamuna Gas' => 3800,
            'Fresh LPG (Meghna Group of Industries)' => 3820,
            'BM LP Gas' => 3780,
        ];

        foreach ($brands as $name => $brand) {
            $products[] = [
                $brand->id,
                ProductType::Package,
                '12 kg New Cylinder Package',
                12,
                $packagePrices[$name] ?? 3850,
                'Brand new 12 kg cylinder with gas + 22 mm safety regulator.',
                $sort++,
            ];
        }

        // 3. Stoves, Regulators & Pipes — 6 products (24 total)
        $products[] = [null, ProductType::Accessory, '1-Burner Gas Stove (Steel)', null, 1550, 'Compact stainless steel single-burner LPG gas stove.', $sort++];
        $products[] = [null, ProductType::Accessory, '2-Burner Gas Stove (Auto-Ignition)', null, 2650, 'Heavy-duty double-burner LPG stove with auto-ignition.', $sort++];
        $products[] = [null, ProductType::Accessory, '2-Burner Tempered Glass Stove', null, 3600, 'Modern tempered glass-top double-burner LPG stove.', $sort++];
        $products[] = [null, ProductType::Accessory, 'Gas Regulator (22 mm Standard)', null, 650, 'Safety-certified 22 mm low-pressure LPG regulator.', $sort++];
        $products[] = [null, ProductType::Accessory, 'Safety Regulator with Pressure Gauge', null, 980, 'Leak-protection regulator with built-in gas level gauge.', $sort++];
        $products[] = [null, ProductType::Accessory, 'Gas Hose Pipe (1.5 m) + Clamps', null, 350, 'Reinforced flame-resistant 1.5 m LPG pipe with 2 clamps.', $sort++];

        foreach ($products as [$brandId, $type, $name, $size, $price, $description, $order]) {
            $brandSlug = $brandId ? substr(Str::slug($brands->firstWhere('id', $brandId)->name), 0, 14) : 'acc';
            $nameSlug = substr(Str::slug($name), 0, 16);
            $sku = strtoupper("{$brandSlug}-{$nameSlug}-{$type->value}");

            $product = Product::firstOrCreate(['sku' => $sku], [
                'brand_id' => $brandId,
                'type' => $type,
                'name' => $name,
                'size_kg' => $size,
                'description' => $description,
                'current_price' => $price,
                'price_updated_at' => now(),
                'sort_order' => $order,
            ]);

            if ($product->wasRecentlyCreated) {
                ProductPrice::create([
                    'product_id' => $product->id,
                    'price' => $price,
                    'effective_date' => now()->toDateString(),
                ]);
            }
        }

        // Seed 3 default full-width home banners editable from /admin/banners
        if (Banner::count() === 0) {
            Banner::insert([
                [
                    'tag' => "TODAY'S LIVE RATE",
                    'title' => 'Refill Cylinders Delivered Fast',
                    'subtitle' => 'Choose from all 7 trusted LPG brands across Dhaka',
                    'cta_label' => 'Order Refill',
                    'action_type' => 'refill',
                    'image_path' => 'images/banners/banner_refill.jpg',
                    'sort_order' => 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'tag' => 'COMPLETE SETUP',
                    'title' => 'New Cylinder Package',
                    'subtitle' => 'Sealed cylinder + gas + 22 mm safety regulator delivered home',
                    'cta_label' => 'View Packages',
                    'action_type' => 'package',
                    'image_path' => 'images/banners/banner_package.jpg',
                    'sort_order' => 2,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'tag' => 'CASH OR BKASH • LIVE MAP',
                    'title' => 'Stoves, Regulators & Live Tracking',
                    'subtitle' => 'Pay on delivery or via bKash and track your rider live',
                    'cta_label' => 'Explore Stoves',
                    'action_type' => 'accessories',
                    'image_path' => 'images/banners/banner_stove.jpg',
                    'sort_order' => 3,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        // Seed default backend-managed App Categories & "All Refill Cylinders" Accordion
        if (Category::count() === 0) {
            $refillAccordion = Category::create([
                'name' => 'All Refill Cylinders',
                'slug' => 'all-refill-cylinders',
                'subtitle' => 'Tap to browse all 7 LPG brands & commercial sizes',
                'image_path' => 'images/categories/prod_bashundhara_refill.webp',
                'is_accordion' => true,
                'filter_type' => 'refill',
                'sort_order' => 1,
                'is_active' => true,
            ]);

            $refillChildren = [
                ['Bashundhara LP Gas Refill', '12 kg & 35 kg sealed refills', $brands['Bashundhara LP Gas']->id, null, 'images/categories/prod_bashundhara_refill.webp', 1],
                ['Omera LPG Refill', '12 kg, 35 kg & 45 kg refills', $brands['Omera LPG']->id, null, 'images/categories/prod_omera_package.webp', 2],
                ['LAUGFS Gas Refill', '12 kg yellow cylinder refill', $brands['LAUGFS Gas']->id, null, 'images/categories/prod_cylinder_yellow.webp', 3],
                ['Totalgaz Refill', '12 kg sealed refill cylinder', $brands['Totalgaz']->id, null, 'images/categories/prod_cylinder_red2.webp', 4],
                ['Jamuna Gas Refill', '12 kg & 45 kg refills', $brands['Jamuna Gas']->id, null, 'images/categories/prod_cylinder_blue.webp', 5],
                ['Fresh LPG Refill', 'Meghna Group 12 kg refill', $brands['Fresh LPG (Meghna Group of Industries)']->id, null, 'images/categories/prod_omera_package.webp', 6],
                ['BM LP Gas Refill', '12 kg sealed refill cylinder', $brands['BM LP Gas']->id, null, 'images/categories/prod_cylinder_generic.webp', 7],
                ['Commercial 35–45 kg Refills', 'Hotels, restaurants & catering', null, 'Commercial', 'images/categories/prod_cylinder_blue.webp', 8],
            ];

            foreach ($refillChildren as [$childName, $childSub, $childBrandId, $keyword, $img, $order]) {
                Category::create([
                    'parent_id' => $refillAccordion->id,
                    'name' => $childName,
                    'slug' => Str::slug($childName),
                    'subtitle' => $childSub,
                    'image_path' => $img,
                    'is_accordion' => false,
                    'filter_type' => 'refill',
                    'brand_id' => $childBrandId,
                    'search_keyword' => $keyword,
                    'sort_order' => $order,
                    'is_active' => true,
                ]);
            }

            $gridCategories = [
                ['New Cylinder Packages', 'Cylinder + Gas + Regulator', 'package', null, 'images/categories/prod_omera_package.webp', 2],
                ['1 & 2 Burner Stoves', 'Steel & tempered glass top', 'accessory', 'Stove', 'images/categories/prod_stove_double.webp', 3],
                ['Gas Regulators', '22 mm safety & gauge valves', 'accessory', 'Regulator', 'images/categories/prod_regulator.webp', 4],
                ['Gas Hose Pipes', 'Flame-resistant 1.5 m + clamps', 'accessory', 'Pipe', 'images/categories/prod_hose_pipe.webp', 5],
            ];

            foreach ($gridCategories as [$catName, $catSub, $filterType, $keyword, $img, $order]) {
                Category::create([
                    'name' => $catName,
                    'slug' => Str::slug($catName),
                    'subtitle' => $catSub,
                    'image_path' => $img,
                    'is_accordion' => false,
                    'filter_type' => $filterType,
                    'search_keyword' => $keyword,
                    'sort_order' => $order,
                    'is_active' => true,
                ]);
            }
        }
    }
}
