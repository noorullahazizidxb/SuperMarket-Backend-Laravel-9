<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\salesman;
use App\Models\importedbills;

class company extends Model
{
    protected $table = 'companies';

    protected $fillable=[
        'Company_Name',
        'Phone_Numbers',
        'Com_Info',
        'Path'
    ];
    public function Salesman(){
        return $this->hasMany(salesman::class, 'Company_Id', 'id');
    }
    public function importedbills(){
        return $this->hasMany(importedbills::class, 'Company_ID','id');

    }
   
    use HasFactory;
}
