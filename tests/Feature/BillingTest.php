<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use RefreshDatabase;

    private function checkout(string $type, array $items, ?int $customerId = null)
    {
        return $this->postJson("/api/v1/{$type}", [
            'customer_id' => $customerId ?? $this->customer()->id,
            'items' => $items,
        ]);
    }

    public function test_a_sale_takes_stock_oldest_first_and_banks_the_full_total(): void
    {
        $register = $this->register(1000);
        $this->cashier();
        $product = $this->stockedProduct(3, 10);

        $this->checkout('sales', [['product_id' => $product->id, 'quantity' => 5, 'unit_price' => 25]])
            ->assertCreated()
            ->assertJson(['bill_number' => 1, 'total' => 125]);

        $this->assertSame([0, 8], $product->stockBatches()->orderBy('id')->pluck('available_quantity')->all());
        $this->assertSame(1125.0, $register->fresh()->balance);
        $this->assertSame(10.0, Sale::first()->unit_cost);
    }

    public function test_an_out_of_stock_item_rolls_back_the_whole_bill(): void
    {
        $register = $this->register(1000);
        $this->cashier();
        $plenty = $this->stockedProduct(10);
        $scarce = $this->stockedProduct(1);

        $this->checkout('sales', [
            ['product_id' => $plenty->id, 'quantity' => 2, 'unit_price' => 25],
            ['product_id' => $scarce->id, 'quantity' => 2, 'unit_price' => 25],
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->assertSame(10, $this->available($plenty));
        $this->assertSame(0, Sale::count());
        $this->assertSame(1000.0, $register->fresh()->balance);
    }

    public function test_editing_a_sale_adjusts_stock_and_cash(): void
    {
        $register = $this->register(1000);
        $this->cashier();
        $first = $this->stockedProduct(10);
        $second = $this->stockedProduct(10);
        $id = $this->checkout('sales', [['product_id' => $first->id, 'quantity' => 4, 'unit_price' => 25]])->json('line_id');

        $this->putJson("/api/v1/sales/{$id}", ['product_id' => $second->id, 'quantity' => 2])->assertOk();

        $this->assertSame(10, $this->available($first));
        $this->assertSame(8, $this->available($second));
        $this->assertSame(1050.0, $register->fresh()->balance);
    }

    public function test_an_edit_that_exceeds_stock_changes_nothing(): void
    {
        $register = $this->register(1000);
        $this->cashier();
        $product = $this->stockedProduct(5);
        $id = $this->checkout('sales', [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 25]])->json('line_id');

        $this->putJson("/api/v1/sales/{$id}", ['quantity' => 9])->assertUnprocessable();

        $this->assertSame(3, $this->available($product));
        $this->assertSame(2, Sale::find($id)->quantity);
        $this->assertSame(1050.0, $register->fresh()->balance);
    }

    public function test_a_loan_takes_stock_but_money_arrives_only_when_paid(): void
    {
        $register = $this->register(1000);
        $this->cashier();
        $product = $this->stockedProduct(10);
        $id = $this->checkout('loans', [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 25]])->json('line_id');

        $this->assertSame(7, $this->available($product));
        $this->assertSame(1000.0, $register->fresh()->balance);

        $this->postJson("/api/v1/loans/{$id}/pay")->assertSuccessful();
        $this->postJson("/api/v1/loans/{$id}/pay")->assertNotFound();

        $this->assertSame(1075.0, $register->fresh()->balance);
        $this->assertSame(7, $this->available($product));
        $this->assertSame(1, Sale::count());
        $this->assertSame(0, Loan::count());
    }

    public function test_cancelling_a_loan_returns_the_stock(): void
    {
        $this->register();
        $this->cashier();
        $product = $this->stockedProduct(2, 2);
        $id = $this->checkout('loans', [['product_id' => $product->id, 'quantity' => 3, 'unit_price' => 25]])->json('line_id');

        $this->deleteJson("/api/v1/loans/{$id}")->assertNoContent();

        $this->assertSame([2, 2], $product->stockBatches()->orderBy('id')->pluck('available_quantity')->all());
    }

    public function test_quantities_must_be_positive_whole_numbers(): void
    {
        $this->register();
        $this->cashier();
        $product = $this->stockedProduct(5);

        foreach ([0, -3, 1.5] as $quantity) {
            $this->checkout('sales', [['product_id' => $product->id, 'quantity' => $quantity, 'unit_price' => 25]])
                ->assertUnprocessable();
        }
        $this->checkout('sales', [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => -5]])->assertUnprocessable();
    }

    public function test_sales_search_treats_text_as_text(): void
    {
        $this->register();
        $this->cashier();
        $product = $this->stockedProduct(5);
        $this->checkout('sales', [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 25]]);

        $this->getJson('/api/v1/sales?search=1')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/sales?search=%27%20OR%201%3D1%20--')->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/sales?search=%25')->assertJsonCount(0, 'data');
    }
}
