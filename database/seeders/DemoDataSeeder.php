<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Expense;
use App\Models\Member;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        Model::unguard();

        try {
            DB::transaction(function () {
                $this->seedMasterData();

                if (! Purchase::exists()) {
                    $this->seedPurchases();
                }

                if (! Sale::exists()) {
                    $this->seedSales();
                }

                $this->seedExpenses();
            });
        } finally {
            Model::reguard();
        }
    }

    private function seedMasterData(): void
    {
        foreach ([
            'Beverages',
            'Snacks',
            'Dairy',
            'Bakery',
            'Household',
            'Personal Care',
            'Frozen Foods',
            'Stationery',
        ] as $name) {
            Category::query()->updateOrCreate(['name' => $name]);
        }

        $categoryIds = Category::query()->pluck('id', 'name');

        foreach ([
            ['code' => 'P000001', 'name' => 'Espresso Beans 1kg', 'category' => 'Beverages', 'brand' => 'Bean & Co.', 'purchase_price' => 12, 'discount' => 0, 'selling_price' => 18, 'stock' => 40],
            ['code' => 'P000002', 'name' => 'Green Tea 25ct', 'category' => 'Beverages', 'brand' => 'Leaf & Co.', 'purchase_price' => 4, 'discount' => 0, 'selling_price' => 7, 'stock' => 60],
            ['code' => 'P000003', 'name' => 'Orange Juice 1L', 'category' => 'Beverages', 'brand' => 'Sunny Grove', 'purchase_price' => 2, 'discount' => 0, 'selling_price' => 4, 'stock' => 48],
            ['code' => 'P000004', 'name' => 'Mineral Water 24-Pack', 'category' => 'Beverages', 'brand' => 'PureFlow', 'purchase_price' => 5, 'discount' => 5, 'selling_price' => 9, 'stock' => 36],
            ['code' => 'P000005', 'name' => 'Chocolate Chip Cookies', 'category' => 'Snacks', 'brand' => "Baker's Best", 'purchase_price' => 2, 'discount' => 0, 'selling_price' => 4, 'stock' => 80],
            ['code' => 'P000006', 'name' => 'Salted Cashews 250g', 'category' => 'Snacks', 'brand' => 'Nutty Delights', 'purchase_price' => 4, 'discount' => 0, 'selling_price' => 7, 'stock' => 45],
            ['code' => 'P000007', 'name' => 'Potato Chips', 'category' => 'Snacks', 'brand' => 'Crisp Co.', 'purchase_price' => 1, 'discount' => 0, 'selling_price' => 3, 'stock' => 90],
            ['code' => 'P000008', 'name' => 'Granola Bars 6ct', 'category' => 'Snacks', 'brand' => "Nature's Path", 'purchase_price' => 3, 'discount' => 0, 'selling_price' => 5, 'stock' => 3],
            ['code' => 'P000009', 'name' => 'Whole Milk 1L', 'category' => 'Dairy', 'brand' => 'Happy Cow', 'purchase_price' => 2, 'discount' => 0, 'selling_price' => 3, 'stock' => 50],
            ['code' => 'P000010', 'name' => 'Greek Yogurt 500g', 'category' => 'Dairy', 'brand' => 'Happy Cow', 'purchase_price' => 3, 'discount' => 0, 'selling_price' => 5, 'stock' => 30],
            ['code' => 'P000011', 'name' => 'Cheddar Cheese 250g', 'category' => 'Dairy', 'brand' => 'Dairyland', 'purchase_price' => 4, 'discount' => 0, 'selling_price' => 7, 'stock' => 25],
            ['code' => 'P000012', 'name' => 'Sourdough Loaf', 'category' => 'Bakery', 'brand' => 'Crust & Crumb', 'purchase_price' => 2, 'discount' => 0, 'selling_price' => 5, 'stock' => 5],
            ['code' => 'P000013', 'name' => 'Butter Croissant', 'category' => 'Bakery', 'brand' => 'Crust & Crumb', 'purchase_price' => 1, 'discount' => 0, 'selling_price' => 3, 'stock' => 40],
            ['code' => 'P000014', 'name' => 'Blueberry Muffin', 'category' => 'Bakery', 'brand' => 'Crust & Crumb', 'purchase_price' => 1, 'discount' => 0, 'selling_price' => 3, 'stock' => 35],
            ['code' => 'P000015', 'name' => 'Dish Soap 500ml', 'category' => 'Household', 'brand' => 'Clean Home', 'purchase_price' => 2, 'discount' => 0, 'selling_price' => 4, 'stock' => 55],
            ['code' => 'P000016', 'name' => 'Laundry Detergent 2L', 'category' => 'Household', 'brand' => 'Clean Home', 'purchase_price' => 6, 'discount' => 10, 'selling_price' => 10, 'stock' => 24],
            ['code' => 'P000017', 'name' => 'Paper Towels 6-Roll', 'category' => 'Household', 'brand' => 'SoftTouch', 'purchase_price' => 4, 'discount' => 0, 'selling_price' => 7, 'stock' => 33],
            ['code' => 'P000018', 'name' => 'Shampoo 400ml', 'category' => 'Personal Care', 'brand' => 'Glow', 'purchase_price' => 3, 'discount' => 0, 'selling_price' => 6, 'stock' => 28],
            ['code' => 'P000019', 'name' => 'Toothpaste 100ml', 'category' => 'Personal Care', 'brand' => 'FreshSmile', 'purchase_price' => 2, 'discount' => 0, 'selling_price' => 4, 'stock' => 42],
            ['code' => 'P000020', 'name' => 'Hand Soap 250ml', 'category' => 'Personal Care', 'brand' => 'Clean Home', 'purchase_price' => 1, 'discount' => 0, 'selling_price' => 3, 'stock' => 60],
            ['code' => 'P000021', 'name' => 'Frozen Pizza', 'category' => 'Frozen Foods', 'brand' => 'QuickBite', 'purchase_price' => 3, 'discount' => 0, 'selling_price' => 6, 'stock' => 4],
            ['code' => 'P000022', 'name' => 'Vanilla Ice Cream 1L', 'category' => 'Frozen Foods', 'brand' => "Frosty's", 'purchase_price' => 3, 'discount' => 0, 'selling_price' => 6, 'stock' => 0],
            ['code' => 'P000023', 'name' => 'Ballpoint Pens 10ct', 'category' => 'Stationery', 'brand' => 'WriteWell', 'purchase_price' => 2, 'discount' => 0, 'selling_price' => 4, 'stock' => 70],
            ['code' => 'P000024', 'name' => 'Sticky Notes 3-Pack', 'category' => 'Stationery', 'brand' => 'NotePro', 'purchase_price' => 1, 'discount' => 0, 'selling_price' => 3, 'stock' => 65],
            ['code' => 'P000025', 'name' => 'Notebook A5', 'category' => 'Stationery', 'brand' => 'NotePro', 'purchase_price' => 1, 'discount' => 0, 'selling_price' => 3, 'stock' => 50],
        ] as $product) {
            Product::query()->updateOrCreate(
                ['name' => $product['name']],
                [
                    'category_id' => $categoryIds[$product['category']],
                    'code' => $product['code'],
                    'brand' => $product['brand'],
                    'purchase_price' => $product['purchase_price'],
                    'discount' => $product['discount'],
                    'selling_price' => $product['selling_price'],
                    'stock' => $product['stock'],
                ]
            );
        }

        foreach ([
            ['code' => '00001', 'name' => 'Olivia Bennett', 'address' => '12 Maple Street', 'phone' => '+1 555 0101'],
            ['code' => '00002', 'name' => 'Liam Carter', 'address' => '48 Oak Avenue', 'phone' => '+1 555 0102'],
            ['code' => '00003', 'name' => 'Emma Sullivan', 'address' => '7 Pine Road', 'phone' => '+1 555 0103'],
            ['code' => '00004', 'name' => 'Noah Peterson', 'address' => '33 Cedar Lane', 'phone' => '+1 555 0104'],
            ['code' => '00005', 'name' => 'Ava Robinson', 'address' => '91 Birch Court', 'phone' => '+1 555 0105'],
            ['code' => '00006', 'name' => 'Ethan Brooks', 'address' => '5 Elm Street', 'phone' => '+1 555 0106'],
            ['code' => '00007', 'name' => 'Sophia Turner', 'address' => '22 Willow Drive', 'phone' => '+1 555 0107'],
            ['code' => '00008', 'name' => 'Mason Reed', 'address' => '64 Aspen Way', 'phone' => '+1 555 0108'],
        ] as $member) {
            Member::query()->updateOrCreate(['code' => $member['code']], $member);
        }

        foreach ([
            ['name' => 'Fresh Harvest Co.', 'address' => '18 Market Square', 'phone' => '+1 555 0201'],
            ['name' => 'Metro Wholesale', 'address' => '240 Industrial Boulevard', 'phone' => '+1 555 0202'],
            ['name' => 'Sunrise Distributors', 'address' => '12 Commerce Park', 'phone' => '+1 555 0203'],
            ['name' => 'Pacific Trading', 'address' => '77 Harbor Street', 'phone' => '+1 555 0204'],
            ['name' => 'Global Foods Supply', 'address' => '300 Logistics Drive', 'phone' => '+1 555 0205'],
        ] as $supplier) {
            Supplier::query()->updateOrCreate(['name' => $supplier['name']], $supplier);
        }
    }

    private function seedPurchases(): void
    {
        $supplierIds = Supplier::query()->pluck('id', 'name');
        $prices = Product::query()->pluck('purchase_price', 'code');

        foreach ([
            [
                'supplier' => 'Metro Wholesale',
                'discount' => 0,
                'day' => 1,
                'time' => '09:15',
                'items' => ['P000001' => 12, 'P000005' => 24, 'P000016' => 10],
            ],
            [
                'supplier' => 'Fresh Harvest Co.',
                'discount' => 0,
                'day' => 3,
                'time' => '10:00',
                'items' => ['P000003' => 24, 'P000009' => 30, 'P000010' => 15, 'P000014' => 20],
            ],
            [
                'supplier' => 'Sunrise Distributors',
                'discount' => 5,
                'day' => 5,
                'time' => '09:30',
                'items' => ['P000006' => 15, 'P000011' => 12, 'P000015' => 24],
            ],
            [
                'supplier' => 'Pacific Trading',
                'discount' => 0,
                'day' => 6,
                'time' => '11:15',
                'items' => ['P000018' => 18, 'P000019' => 24, 'P000020' => 36],
            ],
            [
                'supplier' => 'Global Foods Supply',
                'discount' => 0,
                'day' => 8,
                'time' => '10:45',
                'items' => ['P000021' => 18, 'P000022' => 12, 'P000023' => 24],
            ],
        ] as $data) {
            $date = $this->monthDate($data['day'], $data['time']);
            $totalPrice = 0;
            $totalItems = 0;
            $details = [];

            foreach ($data['items'] as $code => $quantity) {
                $purchasePrice = (int) $prices[$code];
                $subtotal = $purchasePrice * $quantity;
                $totalPrice += $subtotal;
                $totalItems += $quantity;
                $details[] = [
                    'product_id' => Product::query()->where('code', $code)->value('id'),
                    'purchase_price' => $purchasePrice,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $purchase = Purchase::query()->create([
                'supplier_id' => $supplierIds[$data['supplier']],
                'total_items' => $totalItems,
                'total_price' => $totalPrice,
                'discount' => $data['discount'],
                'paid_amount' => (int) round($totalPrice - ($data['discount'] / 100 * $totalPrice)),
                'status' => 'completed',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            foreach ($details as $detail) {
                PurchaseDetail::query()->create($detail + [
                    'purchase_id' => $purchase->id,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }
        }
    }

    private function seedSales(): void
    {
        $products = Product::query()->orderBy('code')->get();
        $memberIds = Member::query()->orderBy('code')->pluck('id')->values();
        $cashierId = User::query()->where('email', 'cashier@pos.com')->value('id')
            ?? User::query()->where('role', 2)->value('id');
        $adminId = User::query()->where('email', 'admin@pos.com')->value('id')
            ?? User::query()->where('role', 1)->value('id');
        $memberDiscount = (int) (Setting::first()?->discount ?? 0);
        $maxDay = max(1, (int) now()->format('d'));

        for ($i = 0; $i < 30; $i++) {
            $date = $this->monthDate(
                1 + (int) floor($i * ($maxDay - 1) / 29),
                sprintf('%02d:%02d', 8 + ($i % 10), ($i * 7) % 60)
            );

            $lineCount = 1 + ($i % 4);
            $details = [];
            $totalItems = 0;
            $totalPrice = 0;

            for ($j = 0; $j < $lineCount; $j++) {
                $product = $products[($i * 3 + $j * 5) % $products->count()];
                $quantity = 3 + (($i + $j) % 4);
                $discount = (int) $product->discount;
                $subtotal = (int) round($product->selling_price * $quantity * (1 - $discount / 100));

                $details[] = [
                    'product_id' => $product->id,
                    'selling_price' => $product->selling_price,
                    'quantity' => $quantity,
                    'discount' => $discount,
                    'subtotal' => $subtotal,
                ];
                $totalItems += $quantity;
                $totalPrice += $subtotal;
            }

            $memberId = $i % 3 === 0 ? $memberIds[$i % $memberIds->count()] : null;
            $discount = $memberId ? $memberDiscount : 0;
            $totalPay = (int) round($totalPrice - ($discount / 100 * $totalPrice));
            $receivedAmount = (int) (ceil(($totalPay + 1) / 10) * 10);

            $sale = Sale::query()->create([
                'member_id' => $memberId,
                'user_id' => $i % 4 === 0 ? $adminId : $cashierId,
                'total_items' => $totalItems,
                'total_price' => $totalPrice,
                'discount' => $discount,
                'total_pay' => $totalPay,
                'received_amount' => $receivedAmount,
                'status' => 'completed',
                'created_at' => $date,
                'updated_at' => $date,
            ]);

            foreach ($details as $detail) {
                SaleDetail::query()->create($detail + [
                    'sale_id' => $sale->id,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);
            }
        }
    }

    private function seedExpenses(): void
    {
        foreach ([
            ['description' => 'Store Rent', 'amount' => 200, 'day' => 1],
            ['description' => 'Electricity Bill', 'amount' => 45, 'day' => 2],
            ['description' => 'Internet Subscription', 'amount' => 60, 'day' => 3],
            ['description' => 'Staff Wages', 'amount' => 120, 'day' => 5],
            ['description' => 'Cleaning Supplies', 'amount' => 25, 'day' => 6],
            ['description' => 'Packaging Materials', 'amount' => 30, 'day' => 7],
            ['description' => 'Delivery Fee', 'amount' => 35, 'day' => 8],
            ['description' => 'Water Bill', 'amount' => 20, 'day' => 9],
        ] as $expense) {
            $date = $this->monthDate($expense['day'], '08:00');

            Expense::query()->updateOrCreate(
                ['description' => $expense['description']],
                [
                    'amount' => $expense['amount'],
                    'created_at' => $date,
                    'updated_at' => $date,
                ]
            );
        }
    }

    private function monthDate(int $day, string $time): Carbon
    {
        $day = max(1, min($day, (int) now()->format('d')));

        return now()->startOfMonth()->addDays($day - 1)->setTimeFromTimeString($time);
    }
}
