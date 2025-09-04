<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Stmt\Use_;

class File extends Model
{
    use HasFactory;
    protected $fillable =
    [
        'file',
        'group_id',
        'status'

    ];
    public function user()
    {

        return $this->belongsToMany(User::class, 'user_files');
    }
    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public static function getAllFiles()
    {
        return self::all();
    }


    public function checkouts()
    {
        return $this->hasMany(checkouts::class);
    }

    public function backups()
    {
        return $this->hasMany(Backup::class, 'file_id');
    }


}
