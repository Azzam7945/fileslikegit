<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Traits\HasRoles;

class UserFile extends Model
{
    use HasFactory;
    protected $fillable = [

        'user_id',
        'file_id',

    ];


}
