<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Softdeletes extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->softDeletes();
            $table->string("Deleted_BY")->nullable();

        });
        Schema::table('products', function (Blueprint $table) {
            $table->softDeletes();
            $table->string("Deleted_BY")->nullable();

        });
        Schema::table('loans', function (Blueprint $table) {
            $table->softDeletes();
            $table->string("Deleted_BY")->nullable();
        });
        Schema::table('expanses', function (Blueprint $table) {
            $table->softDeletes();
            $table->string("Deleted_BY")->nullable();

        });
        Schema::table('importedbills', function (Blueprint $table) {
            $table->softDeletes();
            $table->string("Deleted_BY")->nullable();

        });
        Schema::table('importedproducts', function (Blueprint $table) {
            $table->softDeletes();
            $table->string("Deleted_BY")->nullable();

        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
