<?php

namespace Database\Seeders;

use App\Enums\PosOrderStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\PosOrder;
use App\Models\Product;
use App\Models\StaffUser;
use Illuminate\Database\Seeder;

/**
 * Seeds realistic customers and recent paid POS orders so the coffee-demo
 * dashboard, reports, order history, and loyalty screens look complete.
 */
class DemoShowcaseDataSeeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::query()->first();
        $cashier = StaffUser::query()->where('email', 'cashier@fancy-coffee.test')->first()
            ?? StaffUser::query()->first();

        if ($branch === null || $cashier === null) {
            return;
        }

        $demoCustomers = [
            ['phone' => '0501000001', 'name' => 'Abdullah Al-Harbi', 'email' => 'abdullah@demo.test', 'referral_code' => 'BREW101', 'points_balance' => 240],
            ['phone' => '0501000002', 'name' => 'Sara Al-Qahtani', 'email' => 'sara@demo.test', 'referral_code' => 'BREW102', 'points_balance' => 185],
            ['phone' => '0501000003', 'name' => 'Faisal Al-Otaibi', 'email' => 'faisal@demo.test', 'referral_code' => 'BREW103', 'points_balance' => 95],
            ['phone' => '0501000004', 'name' => 'Noura Al-Dosari', 'email' => 'noura@demo.test', 'referral_code' => 'BREW104', 'points_balance' => 310],
            ['phone' => '0501000005', 'name' => 'Omar Al-Zahrani', 'email' => 'omar@demo.test', 'referral_code' => 'BREW105', 'points_balance' => 60],
            ['phone' => '0501000006', 'name' => 'Lina Al-Ghamdi', 'email' => 'lina@demo.test', 'referral_code' => 'BREW106', 'points_balance' => 150],
        ];

        $customers = [];
        foreach ($demoCustomers as $data) {
            $customers[] = Customer::query()->updateOrCreate(
                ['phone' => $data['phone']],
                $data,
            );
        }

        $products = Product::query()->where('show_on_menu', true)->take(12)->get();
        if ($products->isEmpty()) {
            return;
        }

        $paymentMethods = ['card', 'cash', 'mada', 'card', 'apple_pay'];

        for ($i = 1; $i <= 18; $i++) {
            $orderNumber = sprintf('DEMO-%s-%03d', now('Asia/Riyadh')->format('Ymd'), $i);
            if (PosOrder::query()->where('order_number', $orderNumber)->exists()) {
                continue;
            }

            $picked = $products->slice(($i - 1) % max(1, $products->count() - 2), 2)->values();
            if ($picked->isEmpty()) {
                $picked = $products->take(1);
            }

            $lineItems = [];
            $subtotal = 0.0;
            $vatTotal = 0.0;

            foreach ($picked as $idx => $product) {
                $qty = ($i + $idx) % 2 === 0 ? 2 : 1;
                $unitExVat = (float) $product->price_ex_vat;
                $vatRate = (float) ($product->vat_rate ?? 15);
                $lineExVat = round($unitExVat * $qty, 2);
                $lineVat = round($lineExVat * ($vatRate / 100), 2);
                $subtotal += $lineExVat;
                $vatTotal += $lineVat;

                $lineItems[] = [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'name_en' => $product->name_en,
                    'name_ar' => $product->name_ar,
                    'quantity' => $qty,
                    'unit_price_ex_vat' => $unitExVat,
                    'vat_rate' => $vatRate,
                    'line_total_ex_vat' => $lineExVat,
                    'line_vat' => $lineVat,
                    'line_total_inc_vat' => round($lineExVat + $lineVat, 2),
                ];
            }

            $paidAt = now('Asia/Riyadh')
                ->subDays($i % 7)
                ->setHour(8 + ($i % 12))
                ->setMinute(($i * 11) % 60);

            $customer = $customers[$i % count($customers)];

            PosOrder::query()->create([
                'branch_id' => $branch->id,
                'customer_id' => $customer->id,
                'cashier_id' => $cashier->id,
                'order_number' => $orderNumber,
                'status' => PosOrderStatus::Paid,
                'payment_method' => $paymentMethods[$i % count($paymentMethods)],
                'subtotal_ex_vat' => round($subtotal, 2),
                'discount_ex_vat' => 0,
                'promo_discount_ex_vat' => 0,
                'loyalty_discount_ex_vat' => 0,
                'vat_total' => round($vatTotal, 2),
                'total_inc_vat' => round($subtotal + $vatTotal, 2),
                'loyalty_points_redeemed' => 0,
                'line_items' => $lineItems,
                'metadata' => ['demo_seed' => true],
                'paid_at' => $paidAt,
                'delivered_at' => $paidAt->copy()->addMinutes(5),
                'created_at' => $paidAt,
                'updated_at' => $paidAt,
            ]);
        }
    }
}
