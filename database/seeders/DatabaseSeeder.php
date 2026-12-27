<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

/** What every installation needs. Demo content lives in DemoSeeder. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! Account::query()->where('is_cash_register', true)->exists()) {
            (new Account)->forceFill(['name' => 'Shop Cash', 'balance' => 0, 'is_cash_register' => true])->save();
        }
    }
}
