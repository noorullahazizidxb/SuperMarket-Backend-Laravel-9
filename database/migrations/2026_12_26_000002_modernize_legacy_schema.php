<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Upgrades the original schema (every value stored as a string) in place.
 *
 * MySQL cannot roll back DDL, so all data is validated before the first ALTER.
 * Every row is preserved; the only column dropped (Available_Total_Price) is
 * derived from available quantity x unit cost.
 */
return new class extends Migration
{
    private const INTEGER = '^-?[0-9]+$';

    private const DECIMAL = '^-?[0-9]+([.][0-9]+)?([eE]-?[0-9]+)?$';

    /** table => [column => pattern], using the legacy names. */
    private const NUMERIC_COLUMNS = [
        'products' => ['Sale_Price' => self::DECIMAL],
        'salesmen' => ['Company_Id' => self::INTEGER],
        'acounttypes' => ['Amount_Available' => self::DECIMAL],
        'importedbills' => [
            'Company_ID' => self::INTEGER, 'Sales_Man_ID' => self::INTEGER, 'Acount_Type' => self::INTEGER,
            'Total_Money' => self::DECIMAL, 'Total_Paid' => self::DECIMAL, 'Total_reminder' => self::DECIMAL,
        ],
        'importedproducts' => [
            'Product_ID' => self::INTEGER, 'Quantity' => self::INTEGER, 'Available_Quantity' => self::INTEGER,
            'In_Price' => self::DECIMAL, 'Total_Price' => self::DECIMAL,
        ],
        'sales' => [
            'Bill_Number' => self::INTEGER, 'Customer_ID' => self::INTEGER, 'Product_ID' => self::INTEGER,
            'Quantity' => self::INTEGER, 'Price' => self::DECIMAL, 'Total_Price' => self::DECIMAL,
        ],
        'loans' => [
            'Bill_Number' => self::INTEGER, 'Customer_ID' => self::INTEGER, 'Product_ID' => self::INTEGER,
            'Quantity' => self::INTEGER, 'Price' => self::DECIMAL, 'Total_Price' => self::DECIMAL,
        ],
        'expanses' => ['UserName' => self::INTEGER, 'Acount_Type' => self::INTEGER, 'Expanse' => self::DECIMAL],
    ];

    public function up(): void
    {
        $this->assertLegacyDataIsNumeric();
        $this->renameTables();
        $this->renameColumns();
        $this->retypeColumns();
        $this->addNewStructures();
        $this->backfill();
        $this->addForeignKeys();
    }

    private function assertLegacyDataIsNumeric(): void
    {
        $problems = [];

        foreach (self::NUMERIC_COLUMNS as $table => $columns) {
            foreach ($columns as $column => $pattern) {
                $ids = DB::table($table)
                    ->whereNotNull($column)
                    ->where($column, 'not regexp', $pattern)
                    ->limit(5)
                    ->pluck('id');

                if ($ids->isNotEmpty()) {
                    $problems[] = "{$table}.{$column} (ids: {$ids->implode(', ')})";
                }
            }
        }

        if ($problems !== []) {
            throw new RuntimeException(
                'Nothing was changed. Fix these non-numeric values first: '.implode('; ', $problems)
            );
        }
    }

    private function renameTables(): void
    {
        Schema::rename('acounttypes', 'accounts');
        Schema::rename('importedbills', 'supplier_bills');
        Schema::rename('importedproducts', 'stock_batches');
        Schema::rename('expanses', 'expenses');
    }

    private function renameColumns(): void
    {
        $renames = [
            'users' => ['Path' => 'avatar_path'],
            'companies' => ['Company_Name' => 'name', 'Phone_Numbers' => 'phone_numbers', 'Com_Info' => 'info', 'Path' => 'logo_path'],
            'salesmen' => ['Sales_Man_Name' => 'name', 'Company_Id' => 'company_id', 'Phone_Numbers' => 'phone_numbers'],
            'products' => ['Product_Name' => 'name', 'Sale_Price' => 'sale_price', 'Product_Description' => 'description', 'Path' => 'image_path', 'Deleted_BY' => 'deleted_by'],
            'customers' => ['Customer_Name' => 'name', 'Customer_Phone' => 'phone'],
            'accounts' => ['Acount_Name' => 'name', 'Amount_Available' => 'balance'],
            'supplier_bills' => [
                'Bill_ID' => 'bill_number', 'Company_ID' => 'company_id', 'Sales_Man_ID' => 'salesman_id',
                'Total_Money' => 'total_amount', 'Total_Paid' => 'paid_amount', 'Total_reminder' => 'remaining_amount',
                'Acount_Type' => 'account_id', 'Deleted_BY' => 'deleted_by',
            ],
            'stock_batches' => [
                'Bill_ID' => 'bill_number', 'Product_ID' => 'product_id', 'Quantity' => 'quantity',
                'In_Price' => 'unit_cost', 'Total_Price' => 'total_cost',
                'Available_Quantity' => 'available_quantity', 'Deleted_BY' => 'deleted_by',
            ],
            'sales' => ['Bill_Number' => 'bill_number', 'Customer_ID' => 'customer_id', 'Product_ID' => 'product_id', 'Quantity' => 'quantity', 'Price' => 'unit_price', 'Total_Price' => 'total_price', 'Deleted_BY' => 'deleted_by'],
            'loans' => ['Bill_Number' => 'bill_number', 'Customer_ID' => 'customer_id', 'Product_ID' => 'product_id', 'Quantity' => 'quantity', 'Price' => 'unit_price', 'Total_Price' => 'total_price', 'Deleted_BY' => 'deleted_by'],
            'expenses' => ['UserName' => 'user_id', 'Expanse' => 'amount', 'Description' => 'description', 'Acount_Type' => 'account_id', 'Deleted_BY' => 'deleted_by'],
        ];

        foreach ($renames as $table => $columns) {
            // The original users table only had `Path` on some installations.
            foreach ($columns as $from => $to) {
                if (Schema::hasColumn($table, $from)) {
                    Schema::table($table, fn (Blueprint $t) => $t->renameColumn($from, $to));
                }
            }
        }

        if (! Schema::hasColumn('users', 'avatar_path')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('avatar_path')->nullable());
        }
    }

    private function retypeColumns(): void
    {
        $money = fn (Blueprint $t, string $c) => $t->decimal($c, 15, 2);
        $id = fn (Blueprint $t, string $c) => $t->unsignedBigInteger($c);

        Schema::table('products', fn (Blueprint $t) => $money($t, 'sale_price')->nullable()->change());
        Schema::table('salesmen', fn (Blueprint $t) => $id($t, 'company_id')->change());
        Schema::table('accounts', fn (Blueprint $t) => $money($t, 'balance')->default(0)->change());

        Schema::table('supplier_bills', function (Blueprint $t) use ($money, $id) {
            foreach (['company_id', 'salesman_id', 'account_id'] as $c) {
                $id($t, $c)->change();
            }
            foreach (['total_amount', 'paid_amount', 'remaining_amount'] as $c) {
                $money($t, $c)->default(0)->change();
            }
        });

        Schema::table('stock_batches', function (Blueprint $t) use ($money, $id) {
            $id($t, 'product_id')->change();
            // Signed on purpose: the legacy code could drive stock negative, and that evidence must survive.
            $t->integer('quantity')->change();
            $t->integer('available_quantity')->change();
            $t->decimal('unit_cost', 15, 4)->change();
            $money($t, 'total_cost')->change();
            $t->dropColumn('Available_Total_Price');
        });

        foreach (['sales', 'loans'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($money, $id) {
                $t->unsignedInteger('bill_number')->change();
                $id($t, 'customer_id')->change();
                $id($t, 'product_id')->change();
                $t->integer('quantity')->change();
                $money($t, 'unit_price')->change();
                $money($t, 'total_price')->change();
            });
        }

        Schema::table('expenses', function (Blueprint $t) use ($money, $id) {
            $id($t, 'user_id')->change();
            $id($t, 'account_id')->change();
            $money($t, 'amount')->change();
        });
    }

    private function addNewStructures(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->string('role', 20)->default('cashier'));
        Schema::table('products', fn (Blueprint $t) => $t->string('barcode', 14)->nullable()->unique());
        Schema::table('accounts', fn (Blueprint $t) => $t->boolean('is_cash_register')->default(false));

        foreach (['sales', 'loans'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->decimal('unit_cost', 15, 4)->default(0);
                $t->unsignedBigInteger('user_id')->nullable();
                $t->index('bill_number');
                $t->index('created_at');
            });
        }

        Schema::table('stock_batches', function (Blueprint $t) {
            $t->index('bill_number');
            $t->index(['product_id', 'available_quantity']);
        });
        Schema::table('supplier_bills', function (Blueprint $t) {
            $t->index('bill_number');
            $t->index('created_at');
        });
        Schema::table('expenses', fn (Blueprint $t) => $t->index('created_at'));

        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->morphs('line');
            $t->foreignId('stock_batch_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('quantity');
        });

        Schema::create('app_settings', function (Blueprint $t) {
            $t->id();
            $t->string('theme', 40);
            $t->string('logo_path')->nullable();
            $t->timestamps();
        });
    }

    private function backfill(): void
    {
        // The original application had no roles. The oldest account becomes the administrator.
        $firstUser = DB::table('users')->min('id');
        if ($firstUser !== null) {
            DB::table('users')->where('id', $firstUser)->update(['role' => 'admin']);
        }

        // The original code hard-coded account 1 as the shop's cash.
        DB::table('accounts')->where('id', 1)->update(['is_cash_register' => true]);

        // Frozen copy of the barcode rule so later code changes cannot alter what this migration did.
        DB::table('products')->whereNull('barcode')->orderBy('id')->each(function ($product) {
            $body = '20'.str_pad((string) $product->id, 10, '0', STR_PAD_LEFT);
            $sum = 0;
            foreach (str_split($body) as $i => $digit) {
                $sum += (int) $digit * ($i % 2 === 0 ? 1 : 3);
            }
            DB::table('products')->where('id', $product->id)->update(['barcode' => $body.((10 - $sum % 10) % 10)]);
        });

        foreach (['sales', 'loans'] as $table) {
            DB::statement("update {$table} set unit_cost = coalesce(
                (select avg(b.unit_cost) from stock_batches b where b.product_id = {$table}.product_id), 0)");
        }
    }

    /** Adds a constraint only where the existing rows already satisfy it, so no data has to be removed. */
    private function addForeignKeys(): void
    {
        $keys = [
            ['salesmen', 'company_id', 'companies'],
            ['supplier_bills', 'company_id', 'companies'],
            ['supplier_bills', 'salesman_id', 'salesmen'],
            ['supplier_bills', 'account_id', 'accounts'],
            ['stock_batches', 'product_id', 'products'],
            ['sales', 'product_id', 'products'],
            ['sales', 'customer_id', 'customers'],
            ['loans', 'product_id', 'products'],
            ['loans', 'customer_id', 'customers'],
            ['expenses', 'user_id', 'users'],
            ['expenses', 'account_id', 'accounts'],
        ];

        foreach ($keys as [$table, $column, $parent]) {
            $orphans = DB::table($table)
                ->whereNotExists(fn ($q) => $q->from($parent)->whereColumn("{$parent}.id", "{$table}.{$column}"))
                ->count();

            if ($orphans > 0) {
                Log::warning("Skipped foreign key {$table}.{$column}: {$orphans} rows reference a missing {$parent} record.");
                Schema::table($table, fn (Blueprint $t) => $t->index($column));

                continue;
            }

            Schema::table($table, fn (Blueprint $t) => $t->foreign($column)->references('id')->on($parent)->restrictOnDelete());
        }
    }

    public function down(): void
    {
        throw new RuntimeException('This upgrade is one-way. Restore the database backup taken before migrating.');
    }
};
