<?php

namespace App\Providers;

use App\Models\Account;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Loan;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Salesman;
use App\Models\User;
use App\Policies\AccountPolicy;
use App\Policies\AdminOnlyPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        JsonResource::withoutWrapping();
        Relation::morphMap(['sale' => Sale::class, 'loan' => Loan::class]);

        Gate::policy(Account::class, AccountPolicy::class);
        foreach ([Product::class, Company::class, Salesman::class, Customer::class, Expense::class] as $model) {
            Gate::policy($model, AdminOnlyPolicy::class);
        }
        Gate::define('manage-appearance', fn (User $user) => $user->isAdmin());

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(300)->by($request->user()?->id ?? $request->ip()));
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(20)->by($request->ip()),
        ]);
    }
}
