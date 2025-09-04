<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    use HasFactory;
    protected $fillable = [

        'name',
        'owner_id',

    ];

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_groups');
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function files(){
        return $this->hasMany(File::class);
    }

    public function userGroups()
    {
        return $this->hasMany(UserGroup::class);
    }


    public function invitations()
    {
        return $this->hasMany(Invitation::class);
    }
    public static function getAllGroups()
    {
        return self::all();
    }

    

}
