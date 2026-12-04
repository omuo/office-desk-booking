<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Recurrence extends Model
{
    public const DAYS = [1 => 'L', 2 => 'M', 3 => 'X', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];

    protected $fillable = ['user_id', 'desk_id', 'weekdays', 'date_from', 'date_to', 'start_hour', 'end_hour', 'cancelled_at'];
    protected $casts = ['date_from' => 'date:Y-m-d', 'date_to' => 'date:Y-m-d', 'cancelled_at' => 'datetime', 'start_hour' => 'integer', 'end_hour' => 'integer'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function desk(): BelongsTo { return $this->belongsTo(Desk::class); }
    public function bookings(): HasMany { return $this->hasMany(Booking::class); }

    /** @return array<int> */
    public function days(): array { return array_map('intval', explode(',', $this->weekdays)); }

    public function getDaysLabelAttribute(): string
    {
        return implode(' ', array_map(fn ($d) => __(self::DAYS[$d]), $this->days()));
    }
}
