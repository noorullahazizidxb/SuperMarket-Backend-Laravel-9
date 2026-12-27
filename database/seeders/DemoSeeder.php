<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Account;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Loan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Salesman;
use App\Models\User;
use App\Services\BarcodeService;
use App\Services\BillingService;
use App\Services\ExpenseService;
use App\Services\SupplierBillService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/** Sample data and test logins for local development. Goes through the services so balances stay consistent. */
class DemoSeeder extends Seeder
{
    public function run(BillingService $billing, SupplierBillService $purchases, ExpenseService $expenses, BarcodeService $barcodes): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo data is for local development only.');
        }
        if (Product::query()->exists()) {
            $this->command?->warn('Products already exist; demo data skipped.');

            return;
        }

        $this->call(DatabaseSeeder::class);
        mt_srand(2026);

        $admin = $this->user('Store Admin', 'admin@rhsm.local', 'Admin!Pass2026', Role::Admin);
        $cashier = $this->user('Front Cashier', 'cashier@rhsm.local', 'Cashier!Pass2026', Role::Cashier);

        $register = Account::query()->where('is_cash_register', true)->first();
        $register->update(['balance' => 250000]);
        $bank = Account::create(['name' => 'Bank Account', 'balance' => 500000]);

        $customers = collect(['Walk-in Customer', 'Ahmad Karimi', 'فاطمه احمدی', 'Zarif Noori', 'Maryam Sadat'])
            ->map(fn (string $name, int $i) => Customer::create(['name' => $name, 'phone' => '070000000'.$i]));

        $catalogue = [
            // name, price, unit cost, units bought
            ['Basmati Rice 5kg', 620, 500, 120], ['Cooking Oil 1L', 160, 125, 200], ['Green Tea 500g', 240, 180, 80],
            ['Sugar 1kg', 75, 60, 300], ['Wheat Flour 10kg', 480, 400, 90], ['Red Beans 1kg', 150, 115, 60],
            ['Tomato Paste 800g', 130, 95, 70], ['Fresh Milk 1L', 90, 70, 40], ['Dish Soap 750ml', 110, 80, 35],
            ['Toothpaste 120g', 95, 68, 9], ['Dried Apricots 500g', 320, 240, 6], ['Saffron 1g', 450, 350, 3],
        ];

        $products = collect($catalogue)->map(fn (array $row) => $barcodes->ensure(Product::create([
            'name' => $row[0], 'sale_price' => $row[1], 'description' => "{$row[0]} - everyday stock",
        ])));

        foreach ([['Kabul Foods Ltd', 'Karim'], ['Herat Trading Co', 'Jawad']] as $c => [$companyName, $seller]) {
            $company = Company::create(['name' => $companyName, 'phone_numbers' => '0790000000', 'info' => 'Wholesale supplier']);
            $salesman = Salesman::create(['name' => $seller, 'company_id' => $company->id, 'phone_numbers' => '0791111111']);

            $items = $products->filter(fn ($p, $i) => $i % 2 === $c)->map(fn (Product $p, int $i) => [
                'product_id' => $p->id, 'quantity' => $catalogue[$i][3], 'total_cost' => $catalogue[$i][3] * $catalogue[$i][2],
            ])->values()->all();

            Carbon::setTestNow(now()->startOfYear()->addDays($c * 3));
            $total = array_sum(array_column($items, 'total_cost'));
            $purchases->create([
                'bill_number' => 'DEMO-'.($c + 1), 'company_id' => $company->id, 'salesman_id' => $salesman->id,
                'account_id' => $bank->id, 'paid_amount' => round($total * 0.8), 'items' => $items,
            ]);
            Carbon::setTestNow();
        }

        $today = Carbon::now();
        for ($daysAgo = min(150, (int) $today->dayOfYear - 4); $daysAgo >= 0; $daysAgo -= ($daysAgo > 14 ? 5 : 1)) {
            Carbon::setTestNow($today->copy()->subDays(max(0, $daysAgo))->setTime(10, 30));
            // Only the well-stocked products are sold, so the low-stock examples stay low.
            $items = $products->take(9)->shuffle(mt_rand())->take(mt_rand(1, 3))->map(fn (Product $p) => [
                'product_id' => $p->id, 'quantity' => mt_rand(1, 2), 'unit_price' => $p->sale_price,
            ])->values()->all();
            $type = $daysAgo % 4 === 3 ? Loan::class : Sale::class;
            $customer = $customers[mt_rand(0, $customers->count() - 1)];
            $billing->checkout($type, $customer->id, $items, $cashier->id);
        }
        Carbon::setTestNow();

        $expenses->create(['account_id' => $register->id, 'amount' => 12000, 'description' => 'Shop rent'], $admin->id);
        $expenses->create(['account_id' => $register->id, 'amount' => 1800, 'description' => 'Electricity'], $cashier->id);
    }

    private function user(string $name, string $email, string $password, Role $role): User
    {
        $user = User::query()->firstOrNew(['email' => $email]);
        $user->fill(['name' => $name, 'password' => $password]);
        $user->role = $role;
        $user->save();

        return $user;
    }
}
