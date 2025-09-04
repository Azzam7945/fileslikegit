<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Backup extends Model
{
    use HasFactory;

    protected $fillable = ['file_id','user_id','file_path','file_name','action_type'];

    public function files()
    {
        return $this->belongsTo(File::class, 'user_files');
    }

}
