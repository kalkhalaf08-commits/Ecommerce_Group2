<?php

declare(strict_types=1);

namespace App\Modules\Orders\Database\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
final class OrderSeeder extends Seeder
{
    public function run()
    {
        // $totalOrders = 500000;
        // $chunkSize = 2000;
        $productUuids = DB::table('products')->limit(10000)->pluck('id')->toArray();
        //$userIds = DB::table('users')->pluck('id')->toArray();
        $orderIds = DB::table('orders')->pluck('id')->toArray();


        // Order::factory()->count(500000)->create(
        //     ['user_id' => $userIds[array_rand($userIds)]]
        // );

        OrderItem::factory()->count(1000000)->create([
            'order_id' => $orderIds[array_rand($orderIds)],
            'product_id' => $productUuids[array_rand($productUuids)],
        ]);
    }
}
