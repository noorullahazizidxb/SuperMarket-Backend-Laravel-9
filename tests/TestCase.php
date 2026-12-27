<?php

namespace Tests;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockBatch;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // The tests wipe their database, so never run them against a real one.
        if (! str_ends_with((string) $app['config']->get('database.connections.mysql.database'), '_test')) {
            throw new RuntimeException('Tests must run against a database whose name ends in "_test".');
        }

        return $app;
    }

    protected function admin(): User
    {
        return tap(User::factory()->admin()->create(), fn (User $u) => Sanctum::actingAs($u));
    }

    protected function cashier(): User
    {
        return tap(User::factory()->create(), fn (User $u) => Sanctum::actingAs($u));
    }

    protected function register(float $balance = 1000): Account
    {
        $this->seed(DatabaseSeeder::class);
        $register = Account::query()->where('is_cash_register', true)->firstOrFail();
        $register->update(['balance' => $balance]);

        return $register;
    }

    protected function customer(): Customer
    {
        return Customer::create(['name' => 'Test Customer', 'phone' => '0700000000']);
    }

    /** A product with one stock batch per given quantity, bought at 10 per unit. */
    protected function stockedProduct(int ...$quantities): Product
    {
        $product = Product::factory()->create(['sale_price' => 25]);

        foreach ($quantities as $i => $quantity) {
            StockBatch::create([
                'bill_number' => "T-{$product->id}-{$i}", 'product_id' => $product->id, 'quantity' => $quantity,
                'available_quantity' => $quantity, 'unit_cost' => 10, 'total_cost' => 10 * $quantity,
            ]);
        }

        return $product;
    }

    protected function available(Product $product): int
    {
        return (int) $product->stockBatches()->sum('available_quantity');
    }
}
