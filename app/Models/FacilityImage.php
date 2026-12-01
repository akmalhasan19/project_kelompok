<?php

namespace App\Models;

use Database\Factories\FacilityImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['facility_id', 'path', 'alt_text', 'sort_order', 'is_cover'])]
class FacilityImage extends Model
{
    /** @use HasFactory<FacilityImageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_cover' => 'boolean',
        ];
    }

    /**
     * Fasilitas pemilik gambar.
     *
     * @return BelongsTo<Facility, $this>
     */
    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /**
     * URL publik gambar pada disk `public`.
     *
     * Memakai path relatif agar tetap benar di host/port mana pun
     * (mis. artisan serve, test, atau deployment).
     */
    public function publicUrl(): string
    {
        return '/storage/'.ltrim($this->path, '/');
    }
}
