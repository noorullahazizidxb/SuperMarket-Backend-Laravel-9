<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\importedbills;
use App\Models\expanse;

class acounttype extends Model
{
    
    protected $fillable = [
        'Acount_Name',
        'Amount_Available',
    ];
    public function importedbills(){
        return $this->hasMany(importedbills::class, 'Acount_Type', 'id');
    }
    public function expanse(){
        return $this->hasMany(expanse::class, 'Acount_Type', 'id');
    }
  
    use HasFactory;
}
