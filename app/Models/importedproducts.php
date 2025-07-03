<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Products;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Model\importedbills;
use App\Model\sale;
class importedproducts extends Model
{
    protected $table = 'importedproducts';
    protected $fillable=[
        'Bill_ID',
        'Product_ID',
        'Quantity',
        'In_Price',
        'Total_Price',
        'Available_Quantity',
        'Available_Total_Price',
        'Deleted_BY',

    ];

    public function Products(){
        return $this->belongsTo(Products::class, 'Product_ID');
    }
    public function importedbills(){
        return $this->belongsTo(importedbills::class, 'Bill_ID');
    }


    protected $casts =[
        'Product_ID'=>'integer',
        'Bill_ID'=>'integer',
        'Quantity'=>'integer',
        'In_Price'=>'integer',
        'Total_Price'=>'integer',
        'Available_Quantity'=>'integer',
        'Available_Total_Price'=>'integer',

    ];
    use SoftDeletes;

    use HasFactory;
}
