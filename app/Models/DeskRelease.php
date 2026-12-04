<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeskRelease extends Model
{
    protected $fillable = ['desk_id', 'date', 'notified_at'];
    protected $casts = ['date' => 'date:Y-m-d', 'notified_at' => 'datetime'];

    public function desk(): BelongsTo { return $this->belongsTo(Desk::class); }
}
