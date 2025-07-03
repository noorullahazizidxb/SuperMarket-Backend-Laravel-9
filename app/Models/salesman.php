<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\company;
use App\Models\importedbills;

class salesman extends Model
{
    protected $table='salesmen';
    protected $fillable=[
        'Sales_Man_Name',
        'Company_Id',
        'Phone_Numbers',
        
    ];
    public function companies(){
        return $this->belongsTo(company::class, 'Company_Id');
    }
    public function importedbills(){
        return $this->hasMany(importedbills::class, 'Sales_Man_ID','id');

    }
    use HasFactory;
}
