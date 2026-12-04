<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDevice extends Model
{
    protected $fillable = ['user_id', 'token_hash', 'user_agent', 'last_ip', 'last_seen_at'];
    protected $casts = ['last_seen_at' => 'datetime'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
