<?php

namespace App\Models;
use \App\Models\sale;
use App\Models\loans;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class customer extends Model
{

    protected $table = 'customers';

    protected $fillable=[
        'Customer_Name',
        'Customer_Phone'
    ];
    public function sale(){
        return $this->hasMany(sale::class, 'Customer_ID', 'id');
    }
    public function loan(){
        return $this->hasMany(loans::class, 'Customer_ID', 'id');
    }
    use HasFactory;
}
