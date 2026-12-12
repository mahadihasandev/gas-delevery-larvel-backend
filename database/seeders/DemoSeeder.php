<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Catalog\Models\Product;
use App\Modules\Customer\Models\Customer;
use App\Modules\Order\Actions\CreateOrderAction;
use App\Modules\Order\Actions\DeliverOrderAction;
use App\Modules\Order\Actions\StartDeliveryAction;
use App\Modules\Tracking\Models\RiderLocation;
use Illuminate\Database\Seeder;

/**
 * Local-only demo data: 2 admins, 5 riders, 1 demo app customer, Dhaka customers,
 * and today's orders in every state.
 */
class DemoSeeder extends Seeder
{
    public function run(CreateOrderAction $createOrder, StartDeliveryAction $start, DeliverOrderAction $deliver): void
    {
        $admin = User::updateOrCreate(['email' => 'admin@gasdelivery.test'], [
            'name' => 'Owner',
            'phone' => '01700000001',
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'password' => 'Admin@12345',
        ]);

        User::updateOrCreate(['email' => 'partner@gasdelivery.test'], [
            'name' => 'Partner',
            'phone' => '01700000002',
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'password' => 'Admin@12345',
        ]);

        // Demo Manager account (can view orders, assign deliveries, view live tracking; cannot edit employees)
        User::updateOrCreate(['email' => 'manager@gasdelivery.test'], [
            'name' => 'Kamrul Hasan',
            'phone' => '01700000003',
            'role' => UserRole::Manager,
            'email_verified_at' => now(),
            'password' => 'Manager@123',
        ]);

        // Riders spread across Dhaka so the live map looks real
        $riderSeeds = [
            ['Rahim', 'rahim@gasdelivery.test', '01710000001', 23.7465, 90.3760],
            ['Karim', 'karim@gasdelivery.test', '01710000002', 23.8069, 90.3687],
            ['Jamal', 'jamal@gasdelivery.test', '01710000003', 23.8759, 90.3795],
            ['Sumon', 'sumon@gasdelivery.test', '01710000004', 23.7639, 90.3589],
            ['Babul', 'babul@gasdelivery.test', '01710000005', 23.7937, 90.4066],
        ];

        $riders = collect($riderSeeds)->map(fn (array $r, int $i) => User::updateOrCreate(['phone' => $r[2]], [
            'name' => $r[0],
            'email' => $r[1],
            'role' => UserRole::Rider,
            'password' => 'Rider@123',
            'is_on_duty' => $i < 4,
            'duty_started_at' => $i < 4 ? now()->subHours(3) : null,
            'last_lat' => $r[3],
            'last_lng' => $r[4],
            'last_location_at' => $i < 4 ? now()->subSeconds(30 * ($i + 1)) : now()->subHours(5),
        ]));

        // Demo verified customer for instant testing in the Android customer mode
        $demoCustomerUser = User::updateOrCreate(['email' => 'customer@gasdelivery.test'], [
            'name' => 'Ayesha Rahman',
            'phone' => '01811000001',
            'role' => UserRole::Customer,
            'email_verified_at' => now(),
            'password' => 'Customer@123',
        ]);

        $customers = [
            ['Ayesha Rahman', '01811000001', 'House 12, Road 7, Dhanmondi', 'Dhanmondi', 'Near Rapa Plaza', 23.7461, 90.3742],
            ['Tanvir Hossain', '01811000002', 'Flat 4B, House 33, Road 11, Banani', 'Banani', 'Opposite Banani Club', 23.7937, 90.4043],
            ['Nusrat Jahan', '01811000003', 'House 5, Sector 7, Uttara', 'Uttara', 'Behind Rajlakshmi', 23.8724, 90.3984],
            ['Mizanur Rahman', '01811000004', '45/2 Ring Road, Mohammadpur', 'Mohammadpur', 'Shyamoli Square side', 23.7662, 90.3588],
            ['Farhana Akter', '01811000005', 'House 9, Block C, Mirpur 10', 'Mirpur', 'Near Mirpur 10 circle', 23.8069, 90.3687],
            ['Shakil Ahmed', '01811000006', 'Road 3, Block F, Bashundhara R/A', 'Bashundhara', 'Near Apollo Hospital', 23.8103, 90.4316],
        ];

        $refill = Product::where('type', 'refill')->orderBy('sort_order')->firstOrFail();
        $omera = Product::where('type', 'refill')->orderBy('sort_order')->skip(1)->firstOrFail();
        $package = Product::where('type', 'package')->firstOrFail();
        $pipe = Product::where('name', 'like', 'Gas Hose Pipe%')->firstOrFail();
        $stove = Product::where('name', 'like', '2-Burner Gas Stove%')->firstOrFail();

        $plans = [
            // [customer index, items, rider index|null, final state]
            [0, [[$refill, 1]], 0, 'delivered_cash'],
            [0, [[$omera, 1]], 0, 'out_for_delivery'], // Active trackable order for demo customer
            [1, [[$omera, 2]], 1, 'delivered_bkash'],
            [2, [[$package, 1], [$pipe, 1]], 2, 'out_for_delivery'],
            [3, [[$refill, 1]], 3, 'assigned'],
            [4, [[$stove, 1], [$pipe, 1]], 1, 'assigned'],
            [5, [[$omera, 1]], null, 'pending'],
        ];

        foreach ($plans as [$customerIndex, $items, $riderIndex, $state]) {
            [$name, $phone, $address, $area, $landmark, $lat, $lng] = $customers[$customerIndex];

            $order = $createOrder->execute([
                'customer' => compact('name', 'phone', 'address', 'area', 'landmark', 'lat', 'lng'),
                'items' => array_map(fn (array $i) => ['product_id' => $i[0]->id, 'quantity' => $i[1]], $items),
                'rider_id' => $riderIndex !== null ? $riders[$riderIndex]->id : null,
            ], $admin);

            if (in_array($state, ['out_for_delivery', 'delivered_cash', 'delivered_bkash'], true)) {
                $start->execute($order);
            }

            if ($state === 'delivered_cash') {
                $deliver->execute($order, $riders[$riderIndex], [
                    'payment_method' => 'cash',
                    'amount' => $order->total,
                ]);
            }

            if ($state === 'delivered_bkash') {
                $deliver->execute($order, $riders[$riderIndex], [
                    'payment_method' => 'bkash',
                    'amount' => $order->total,
                    'bkash_trx_id' => 'BK'.random_int(10000000, 99999999),
                    'bkash_sender' => $phone,
                ]);
            }
        }

        // Link demo customer profile to demo app user
        Customer::where('phone', '01811000001')->update(['user_id' => $demoCustomerUser->id]);

        // Seed a realistic multi-point Dhaka GPS trail for Rider Rahim (Google Fit-style live path)
        $rahim = $riders[0];
        if (RiderLocation::where('rider_id', $rahim->id)->count() === 0) {
            $waypoints = [
                [23.7538, 90.3776, 12],
                [23.7524, 90.3772, 10],
                [23.7509, 90.3769, 8],
                [23.7495, 90.3766, 6],
                [23.7484, 90.3764, 4],
                [23.7474, 90.3762, 2],
                [23.7465, 90.3760, 0],
            ];
            $rows = [];
            foreach ($waypoints as [$wLat, $wLng, $minsAgo]) {
                $rows[] = [
                    'rider_id' => $rahim->id,
                    'lat' => $wLat,
                    'lng' => $wLng,
                    'accuracy' => 8.0,
                    'speed' => 5.5,
                    'heading' => 195.0,
                    'recorded_at' => now()->subMinutes($minsAgo),
                    'created_at' => now(),
                ];
            }
            RiderLocation::insert($rows);
        }
    }
}
