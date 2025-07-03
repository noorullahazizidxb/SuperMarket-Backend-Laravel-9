<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\importedproducts;
use App\Models\acountype;
use App\Models\company;
use App\Models\salesman;

class importedbills extends Model
{
    protected $table = 'importedbills';
    protected $casts =[
        'Total_Money'=>'integer',
        'Total_Paid'=>'integer',
        'Total_reminder'=>'integer',
        'Acount_Type'=>'string',       
    ];
    protected $fillable=[
        'Bill_ID',
        'Company_ID',
        'Sales_Man_ID',
        'Total_Money',
        'Total_Paid',
        'Total_reminder',
        'Acount_Type',
        'Deleted_BY',

    ];
    public function importedproducts(){return $this->hasMany(importedproducts::class, 'Bill_ID','Bill_ID');}
    public function salesman(){return $this->belongsTo(salesman::class, 'Sales_Man_ID');}
    public function companies(){return $this->belongsTo(company::class, 'Company_ID'); }
    public function acountype(){  return $this->belongsTo(acounttype::class, 'Acount_Type'); }
    use HasFactory;
    use SoftDeletes;
}
