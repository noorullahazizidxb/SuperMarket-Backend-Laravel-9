<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Product;
use App\Models\Salesman;
use App\Models\StockBatch;
use App\Models\SupplierBill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchasingAndExpensesTest extends TestCase
{
    use RefreshDatabase;

    private function billPayload(int $accountId, array $overrides = []): array
    {
        $company = Company::create(['name' => 'C', 'phone_numbers' => '1', 'info' => 'i']);
        $salesman = Salesman::create(['name' => 'S', 'company_id' => $company->id, 'phone_numbers' => '1']);
        $product = Product::factory()->create();

        return array_merge([
            'bill_number' => 'B-1', 'company_id' => $company->id, 'salesman_id' => $salesman->id,
            'account_id' => $accountId, 'paid_amount' => 300,
            'items' => [['product_id' => $product->id, 'quantity' => 10, 'total_cost' => 400]],
        ], $overrides);
    }

    public function test_recording_a_bill_adds_stock_and_pays_from_the_account(): void
    {
        $register = $this->register(1000);
        $this->admin();

        $this->postJson('/api/v1/supplier-bills', $this->billPayload($register->id))
            ->assertCreated()
            ->assertJson(['total_amount' => 400, 'remaining_amount' => 100]);

        $this->assertSame(700.0, $register->fresh()->balance);
        $this->assertSame(40.0, StockBatch::first()->unit_cost);
    }

    public function test_bill_rules_are_enforced_atomically(): void
    {
        $register = $this->register(100);
        $this->admin();

        $this->postJson('/api/v1/supplier-bills', $this->billPayload($register->id))->assertUnprocessable();
        $this->postJson('/api/v1/supplier-bills', $this->billPayload($register->id, ['paid_amount' => 500]))
            ->assertUnprocessable()->assertJsonValidationErrors('paid_amount');

        $this->assertSame(0, SupplierBill::count());
        $this->assertSame(0, StockBatch::count());
        $this->assertSame(100.0, $register->fresh()->balance);
    }

    public function test_reducing_an_item_below_the_paid_amount_refunds_the_difference(): void
    {
        $register = $this->register(1000);
        $this->admin();
        $payload = $this->billPayload($register->id, ['paid_amount' => 400]);
        $this->postJson('/api/v1/supplier-bills', $payload)->assertCreated();
        $batch = StockBatch::first();

        $this->putJson("/api/v1/stock-batches/{$batch->id}", ['product_id' => $batch->product_id, 'quantity' => 5, 'total_cost' => 200])->assertOk();

        $this->assertSame(800.0, $register->fresh()->balance);
        $this->assertSame(200.0, SupplierBill::first()->paid_amount);
    }

    public function test_sold_items_cannot_be_changed(): void
    {
        $register = $this->register(1000);
        $this->admin();
        $this->postJson('/api/v1/supplier-bills', $this->billPayload($register->id))->assertCreated();
        $batch = StockBatch::first();
        $batch->update(['available_quantity' => 9]);

        $this->putJson("/api/v1/stock-batches/{$batch->id}", ['product_id' => $batch->product_id, 'quantity' => 5, 'total_cost' => 200])->assertUnprocessable();
        $this->deleteJson("/api/v1/stock-batches/{$batch->id}")->assertUnprocessable();
    }

    public function test_expenses_move_money_and_record_the_signed_in_user(): void
    {
        $register = $this->register(500);
        $admin = $this->admin();
        $data = ['account_id' => $register->id, 'amount' => 200, 'description' => 'Rent', 'user_id' => 999];

        $id = $this->postJson('/api/v1/expenses', $data)->assertCreated()->assertJson(['user_id' => $admin->id])->json('id');
        $this->assertSame(300.0, $register->fresh()->balance);

        $this->putJson("/api/v1/expenses/{$id}", ['amount' => 500] + $data)->assertOk();
        $this->assertSame(0.0, $register->fresh()->balance);

        $this->postJson('/api/v1/expenses', ['amount' => 1] + $data)->assertUnprocessable();
        $this->deleteJson("/api/v1/expenses/{$id}")->assertNoContent();
        $this->assertSame(500.0, $register->fresh()->balance);
    }
}
