<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Products;
use App\Models\customer;
use Illuminate\Database\Eloquent\SoftDeletes;


class loans extends Model
{
    protected $table = 'loans';

    protected $fillable=[
        'Bill_Number',
        'Customer_ID',
        'Product_ID',
        'Quantity',
        'Price',
        'Total_Price',
        'Deleted_BY'

    ];
    public function Products(){
        return $this->belongsTo(Products::class, 'Product_ID');
    }
    public function Customer(){
        return $this->belongsTo(customer::class, 'Customer_ID');
    }
    protected $casts =[
        'Bill_Number'=>'string',
        'Product_ID'=>'integer',
        'Quantity'=>'integer',
        'Price'=>'integer',
        'Total_Price'=>'integer'
        
    ];
    use SoftDeletes;
   
    use HasFactory;
}
