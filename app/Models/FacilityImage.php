<?php

namespace App\Models;

use App\Services\FacilityImageService;
use Database\Factories\FacilityImageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class FacilityImage extends Model
{
    /** @var list<string> */
    protected $fillable = ['facility_id', 'path', 'alt_text', 'sort_order', 'is_cover'];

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
     * URL publik gambar pada disk yang dipakai FacilityImageService.
     *
     * Disk lokal menghasilkan URL di bawah APP_URL, sedangkan disk S3
     * menghasilkan URL bucket publik (Supabase Storage di produksi).
     */
    public function publicUrl(): string
    {
        return Storage::disk(FacilityImageService::DISK)->url($this->path);
    }
}
