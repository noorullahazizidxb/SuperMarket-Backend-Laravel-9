<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\BarcodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_low_stock_lists_only_products_under_the_threshold(): void
    {
        $this->cashier();
        $nine = $this->stockedProduct(4, 5);
        $this->stockedProduct(10);
        $empty = Product::factory()->create();

        $response = $this->getJson('/api/v1/products/low-stock')->assertOk()->assertJson(['threshold' => 10]);

        $this->assertEqualsCanonicalizing([$nine->id, $empty->id], array_column($response->json('data'), 'id'));
    }

    public function test_the_threshold_is_configured_in_one_place(): void
    {
        $this->cashier();
        $this->stockedProduct(9);
        config(['supermarket.low_stock_threshold' => 5]);

        $this->getJson('/api/v1/products/low-stock')->assertJsonCount(0, 'data');
    }

    public function test_new_products_get_a_valid_unique_ean13_and_can_be_looked_up(): void
    {
        $this->cashier();
        $create = fn (string $name) => $this->postJson('/api/v1/products', ['name' => $name, 'description' => 'd', 'sale_price' => 5])
            ->assertCreated()->json('barcode');

        $first = $create('A');
        $second = $create('B');

        $this->assertMatchesRegularExpression('/^20\d{11}$/', $first);
        $this->assertTrue(BarcodeService::isValid($first));
        $this->assertNotSame($first, $second);
        $this->getJson("/api/v1/products/lookup?barcode={$first}")->assertOk()->assertJson(['name' => 'A']);
        $this->getJson('/api/v1/products/lookup?barcode=0000000000000')->assertNotFound();
    }

    public function test_manufacturer_barcodes_are_validated(): void
    {
        $this->cashier();
        $data = ['name' => 'A', 'description' => 'd', 'sale_price' => 5];

        $this->postJson('/api/v1/products', $data + ['barcode' => '4006381333930'])->assertUnprocessable();
        $this->postJson('/api/v1/products', $data + ['barcode' => '4006381333931'])->assertCreated();
        $this->postJson('/api/v1/products', $data + ['barcode' => '4006381333931'])->assertUnprocessable();
        // UPC-A printed label read by a scanner as EAN-13.
        $this->postJson('/api/v1/products', $data + ['barcode' => '036000291452'])->assertCreated();
        $this->getJson('/api/v1/products/lookup?barcode=0036000291452')->assertOk();
    }

    public function test_barcode_image_and_labels_render(): void
    {
        $this->cashier();
        $product = Product::factory()->create();

        $this->get("/api/v1/products/{$product->id}/barcode")->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
        $pdf = $this->get("/api/v1/reports/labels?ids[]={$product->id}&copies=4")->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
    }

    public function test_reports_and_receipts_are_pdfs(): void
    {
        $this->register();
        $this->cashier();
        $product = $this->stockedProduct(5);
        $id = $this->postJson('/api/v1/sales', [
            'customer_id' => $this->customer()->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1, 'unit_price' => 25]],
        ])->json('line_id');

        foreach (["sales/{$id}/receipt", 'reports/sales', 'reports/inventory', 'reports/low-stock'] as $path) {
            $response = $this->get("/api/v1/{$path}")->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJson(['totals' => ['sales' => 25, 'profit' => 15], 'low_stock_count' => 1]);
    }

    public function test_products_with_history_cannot_be_deleted_and_uploads_must_be_images(): void
    {
        Storage::fake('uploads');
        $this->admin();
        $product = $this->stockedProduct(1);

        $this->deleteJson("/api/v1/products/{$product->id}")->assertUnprocessable();
        $this->postJson('/api/v1/products', [
            'name' => 'x', 'description' => 'd', 'sale_price' => 1,
            'image' => UploadedFile::fake()->create('shell.php', 5, 'application/x-php'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
    }
}
