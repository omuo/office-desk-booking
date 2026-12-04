<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const CONFIRMED = 'confirmed';
    public const CANCELLED = 'cancelled';
    public const RELEASED = 'released';

    protected $fillable = ['desk_id', 'user_id', 'date', 'start_hour', 'end_hour', 'status', 'checked_in_at', 'cancelled_at', 'recurrence_id'];
    protected $casts = ['date' => 'date:Y-m-d', 'start_hour' => 'integer', 'end_hour' => 'integer', 'checked_in_at' => 'datetime', 'cancelled_at' => 'datetime'];
    protected $attributes = ['status' => self::CONFIRMED];

    public function desk(): BelongsTo { return $this->belongsTo(Desk::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function scopeActive(Builder $q): Builder { return $q->where('status', self::CONFIRMED); }

    /** Reservas que se solapan con [start, end) ese día. */
    public function scopeOverlapping(Builder $q, string $date, int $start, int $end): Builder
    {
        return $q->whereDate('date', $date)->where('start_hour', '<', $end)->where('end_hour', '>', $start);
    }

    public function getHoursAttribute(): string
    {
        return sprintf('%02d:00–%02d:00', $this->start_hour, $this->end_hour);
    }
}
