<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pre-reserva temporal mientras el usuario confirma. */
class BookingHold extends Model
{
    protected $fillable = ['desk_id', 'user_id', 'date', 'start_hour', 'end_hour', 'token', 'expires_at'];
    protected $casts = ['date' => 'date:Y-m-d', 'expires_at' => 'datetime', 'start_hour' => 'integer', 'end_hour' => 'integer'];

    public function desk(): BelongsTo { return $this->belongsTo(Desk::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function scopeLive(Builder $q): Builder { return $q->where('expires_at', '>', now()); }

    public function scopeOverlapping(Builder $q, string $date, int $start, int $end): Builder
    {
        return $q->whereDate('date', $date)->where('start_hour', '<', $end)->where('end_hour', '>', $start);
    }
}
