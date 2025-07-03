<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\importedproducts;
use Illuminate\Database\Eloquent\SoftDeletes;

class Products extends Model
{

    protected $fillable = [
        'Product_Name',
        'Product_Description',
        'Sale_Price',
        'Path',
        'Deleted_BY'

    ];
    public function importedproducts(){
        return $this->hasMany(importedproducts::class, 'Product_ID', 'id');
    }
    public function sale(){
        return $this->hasMany(sale::class, 'Product_ID', 'id');
    }
    public function loan(){
        return $this->hasMany(loans::class, 'Product_ID', 'id');
    }


    use HasFactory;
    use SoftDeletes;

}
