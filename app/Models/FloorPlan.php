<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FloorPlan extends Model
{
    protected $fillable = ['name', 'image_path', 'width', 'height', 'active'];
    protected $casts = ['active' => 'boolean'];

    public function desks(): HasMany { return $this->hasMany(Desk::class)->orderBy('number')->orderBy('code'); }

    public function isSvg(): bool { return (bool) $this->image_path && str_ends_with($this->image_path, '.svg'); }

    /** Contenido del fondo SVG (ya saneado al subirlo) para incrustarlo en la página. */
    public function svgInner(): ?string
    {
        if (! $this->isSvg() || ! \Illuminate\Support\Facades\Storage::disk('local')->exists($this->image_path)) {
            return null;
        }

        return \App\Services\SvgSanitizer::inner(\Illuminate\Support\Facades\Storage::disk('local')->get($this->image_path));
    }

    public static function current(): ?self
    {
        return static::where('active', true)->latest('id')->first();
    }
}
