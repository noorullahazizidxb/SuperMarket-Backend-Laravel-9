<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUpdatedImportedProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('updated_imported_products', function (Blueprint $table) {
            $table->id();
            $table->string("Bill_ID");
            $table->string("Product_ID");
            $table->string("Quantity");
            $table->string("In_Price");
            $table->string("Total_Price");
            $table->string("Available_Quantity");
            $table->string("Available_Total_Price");
            $table->string("Updated_By");

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('updated_imported_products');
    }
}
