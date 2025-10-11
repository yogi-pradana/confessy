<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reply extends Model
{
    protected $fillable = [
        'confession_id',
        'reply',
    ];

    public function confession()
    {
        return $this->belongsTo(Confession::class);
    }
}
