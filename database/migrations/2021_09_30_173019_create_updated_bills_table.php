<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUpdatedBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('updated_bills', function (Blueprint $table) {
            $table->id();
            $table->string('Bill_ID');
            $table->string('Company_ID');
            $table->string('Sales_Man_ID');
            $table->string('Total_Money');
            $table->string('Total_Paid');
            $table->string('Total_reminder');
            $table->string('Acount_Type');
            $table->string('Updated_By');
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
        Schema::dropIfExists('updated_bills');
    }
}
