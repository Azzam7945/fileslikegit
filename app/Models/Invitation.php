<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Invitation extends Model
{
    use HasFactory;

    protected $fillable = [

        'group_id',
        'inviter_id',
        'invitee_id',
        'status',

    ];

    public function group()
{
    return $this->belongsTo(Group::class);
}
}
