<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Imported_ProductsController;
use App\Http\Controllers\Imported_BillController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ExpanseController;
use App\Http\Controllers\CompaniesController;
use App\Http\Controllers\SalesmanController;
use App\Http\Controllers\AccountTypeController;
use App\Http\Controllers\ForPractice_Controller;
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

/*
use App\Http\Controller\PhotoController;
If we want to call a manually Created Method Then We Will Use the line 20
Route::get('/photos/popular', [PhotoController::class, 'popular']);
If we want to route a resource defualt method then we will use line # 22
Route::resource('photos', PhotoController::class);*/
// Route::prefix('Rizq_Halal')->group(function () {
    

//     Route::resources([
//         'Product' => ProductController::class,
//         'Import_Product' => Imported_ProductsController::class,
//         'Imported_Bills' => Imported_BillController::class,
//     ]);
// });
//Route For Registering A user
Route::post('/login',[AuthController::class,'login']);

Route::group(['middleware'=>['auth:sanctum']], function () {
    Route::prefix('Rizq_Halal')->group(function () {
    

        Route::resources([
            'Product' => ProductController::class,
            'Import_Product' => Imported_ProductsController::class,
            'Imported_Bills' => Imported_BillController::class,
            'Sales' => SaleController::class,
            'Loans' => LoanController::class,
            'Customers' => CustomerController::class,
            'Expanses' => ExpanseController::class,
            'Companies' => CompaniesController::class,
            'SalesMan' => SalesmanController::class,
            'Accounts' => AccountTypeController::class,
            'ForPractice'=>ForPractice_Controller::class,
    
        ]);
        Route::get('get_sale_bill_number', [SaleController::class, 'get_bill']);
        Route::get('get_loan_bill_number', [LoanController::class, 'get_bill']);
        Route::put('pay_loan/{loans}', [LoanController::class, 'pay']);
        Route::get('get_all_report', [SaleController::class, 'all_report']);
        Route::get('/Users',[AuthController::class,'get_users']);
        Route::delete('delete_user/{id}',[AuthController::class,'Delete']);
        Route::patch('update_user/{user}',[AuthController::class,'put']);
        Route::post('/signup',[AuthController::class,'register']);
        
    
    });    
    Route::post('/Logout',[AuthController::class,'logout']);
    

});
