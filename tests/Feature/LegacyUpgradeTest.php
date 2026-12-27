<?php

namespace Tests\Feature;

use App\Services\BarcodeService;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

/** Builds the original schema, fills it the way the old code did, then upgrades it in place. */
class LegacyUpgradeTest extends TestCase
{
    private const UPGRADE = '2026_12_26_000002_modernize_legacy_schema';

    protected function setUp(): void
    {
        parent::setUp();
        Artisan::call('db:wipe');
        foreach (glob(database_path('migrations/*.php')) as $file) {
            if (! str_contains($file, self::UPGRADE)) {
                Artisan::call('migrate', ['--path' => $file, '--realpath' => true]);
            }
        }
        $this->seedLegacy();
    }

    protected function tearDown(): void
    {
        // Leave the next test a freshly migrated database.
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    private function seedLegacy(): void
    {
        $now = ['created_at' => '2025-03-04 10:00:00', 'updated_at' => '2025-03-04 10:00:00'];
        DB::table('users')->insert([
            ['name' => 'Owner', 'email' => 'o@x.test', 'password' => 'h'] + $now,
            ['name' => 'Staff', 'email' => 's@x.test', 'password' => 'h'] + $now,
        ]);
        DB::table('companies')->insert(['Company_Name' => 'Co', 'Phone_Numbers' => '1', 'Com_Info' => 'i', 'Path' => 'Companies/a.jpg'] + $now);
        DB::table('salesmen')->insert(['Sales_Man_Name' => 'Sam', 'Company_Id' => '1', 'Phone_Numbers' => '2'] + $now);
        DB::table('acounttypes')->insert(['Acount_Name' => 'پول نقد دوکان', 'Amount_Available' => '1500'] + $now);
        DB::table('products')->insert(['Product_Name' => 'Rice', 'Sale_Price' => '120', 'Product_Description' => 'd', 'Path' => 'Products/r.jpg'] + $now);
        DB::table('customers')->insert(['Customer_Name' => 'Ali', 'Customer_Phone' => '3'] + $now);
        DB::table('importedbills')->insert([
            'Bill_ID' => '55', 'Company_ID' => '1', 'Sales_Man_ID' => '1', 'Total_Money' => '1000',
            'Total_Paid' => '600', 'Total_reminder' => '400', 'Acount_Type' => '1', 'Deleted_BY' => '',
        ] + $now);
        DB::table('importedproducts')->insert([
            'Bill_ID' => '55', 'Product_ID' => '1', 'Quantity' => '30', 'In_Price' => '33.333333333333', 'Total_Price' => '1000',
            'Available_Quantity' => '28', 'Available_Total_Price' => '933', 'Deleted_BY' => '',
        ] + $now);
        $line = ['Customer_ID' => '1', 'Product_ID' => '1', 'Quantity' => '2', 'Price' => '120', 'Total_Price' => '240'] + $now;
        DB::table('sales')->insert(['Bill_Number' => '1'] + $line);
        DB::table('loans')->insert(['Bill_Number' => '1'] + $line);
        DB::table('expanses')->insert(['UserName' => '2', 'Expanse' => '50', 'Description' => 'tea', 'Acount_Type' => '1'] + $now);
        DB::table('personal_access_tokens')->insert(['tokenable_type' => 'App\\Models\\User', 'tokenable_id' => 1, 'name' => 't', 'token' => str_repeat('a', 64)] + $now);
    }

    public function test_every_row_survives_with_typed_columns_barcodes_and_roles(): void
    {
        Artisan::call('migrate', ['--force' => true]);

        $this->assertSame('Rice', DB::table('products')->value('name'));
        $barcode = DB::table('products')->value('barcode');
        $this->assertTrue(BarcodeService::isValid($barcode));
        $this->assertSame(app(BarcodeService::class)->forProductId(1), $barcode);
        $this->assertSame(['admin', 'cashier'], DB::table('users')->orderBy('id')->pluck('role')->all());
        $this->assertEquals(1500, DB::table('accounts')->where('is_cash_register', true)->value('balance'));
        $this->assertSame('پول نقد دوکان', DB::table('accounts')->value('name'));
        $this->assertEquals(33.3333, DB::table('stock_batches')->value('unit_cost'));
        $this->assertSame(28, (int) DB::table('stock_batches')->value('available_quantity'));
        $this->assertEquals(400, DB::table('supplier_bills')->value('remaining_amount'));
        $this->assertEquals(240, DB::table('sales')->value('total_price'));
        $this->assertEquals(33.3333, DB::table('sales')->value('unit_cost'));
        $this->assertSame(1, DB::table('loans')->count());
        $this->assertEquals(50, DB::table('expenses')->value('amount'));
        $this->assertSame('Companies/a.jpg', DB::table('companies')->value('logo_path'));
        $this->assertTrue(Schema::hasColumn('users', 'avatar_path'));
    }

    public function test_bad_data_stops_the_upgrade_before_anything_changes(): void
    {
        DB::table('sales')->update(['Price' => 'twelve']);

        try {
            Artisan::call('migrate', ['--force' => true]);
            $this->fail('The upgrade should have refused to run.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('sales.Price', $e->getMessage());
        }

        $this->assertTrue(Schema::hasTable('importedproducts'));
        $this->assertTrue(Schema::hasColumn('products', 'Product_Name'));
    }
}
