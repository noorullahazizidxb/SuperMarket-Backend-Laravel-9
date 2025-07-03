<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array
     */
    protected $except = [
        //
        'api/login',
        'api/Rizq_Halal/Product/',
        'api/Users/',
        'api/Rizq_Halal/Product/*',
        'api/Rizq_Halal/Import_Product',
        'api/Rizq_Halal/Import_Product/*',
        'api/Rizq_Halal/Companies',
        'api/Rizq_Halal/Accounts',
        'api/Rizq_Halal/Accounts/*',
        'api/Rizq_Halal/Imported_Bills',
        'api/Rizq_Halal/Imported_Bills/*',
        'api/Rizq_Halal/Sales/',
        'api/Rizq_Halal/Sales/*',
        'api/signup/*',
        'api/signup',
        'api/Rizq_Halal/delete_user/*',
        'api/Rizq_Halal/delete_user',
        'api/Rizq_Halal/Expanses',
        'api/Rizq_Halal/Expanses/*',
        'api/Rizq_Halal/Loans/*',
        'api/Rizq_Halal/Loans',
        'api/Rizq_Halal/Customers/',
        'api/Rizq_Halal/Customers/*',
        'api/Rizq_Halal/Companies/*',
        'api/Rizq_Halal/Companies/',
        'api/Rizq_Halal/SalesMan/*',
        'api/Rizq_Halal/SalesMan/',
        'api/Rizq_Halal/pay_loan/*',
        'api/Rizq_Halal/update_user/*',
        'api/Rizq_Halal/update_user/'
        
    ];
}
