<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Models\User;
use App\Models\acounttype;


class expanse extends Model
{
    
    protected $table = 'expanses';

    protected $fillable=[
        'UserName',
        'Expanse',
        'Description',
        'Acount_Type',
        'Deleted_BY'
    ];
    
    
    public function user(){
        return $this->belongsTo(User::class, 'UserName');
    }
    public function acountype(){
        return $this->belongsTo(acounttype::class, 'Acount_Type');
    }
    use SoftDeletes;
    use HasFactory;
}
