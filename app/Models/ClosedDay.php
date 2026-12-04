<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClosedDay extends Model
{
    protected $fillable = ['date', 'name'];
    protected $casts = ['date' => 'date:Y-m-d'];
}
