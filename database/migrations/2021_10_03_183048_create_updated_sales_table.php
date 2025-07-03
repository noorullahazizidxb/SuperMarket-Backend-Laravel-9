<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUpdatedSalesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('updated_sales', function (Blueprint $table) {
            $table->id();
            $table->string("Bill_Number");
            $table->string("Customer_ID");
            $table->string("Product_ID");
            $table->string("Quantity");
            $table->string("Price");
            $table->string("Total_Price");
            $table->string("Updated_By")->nullable();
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
        Schema::dropIfExists('updated_sales');
    }
}
