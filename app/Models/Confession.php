<?php

namespace App\Models;
use App\Models\Reply;

use Illuminate\Database\Eloquent\Model;

class Confession extends Model
{
    protected $fillable = [
        'user_id',
        'message',
        'email_pengirim',
        'status',
    ];

    public function user() 
    {
        return $this->belongsTo(User::class);
    }

    public function replies() {
        return $this->hasMany(Reply::class);
    }
    
    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }
}