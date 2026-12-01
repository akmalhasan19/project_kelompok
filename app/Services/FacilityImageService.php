<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\FacilityImage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class FacilityImageService
{
    public const DISK = 'public';

    /**
     * Simpan gambar baru pada disk publik dan buat record-nya.
     *
     * Nama file selalu dibuat server (ULID + ekstensi dari MIME terdeteksi),
     * tidak pernah memakai nama file kiriman pengguna.
     */
    public function store(
        Facility $facility,
        UploadedFile $file,
        ?string $altText = null,
        bool $isCover = false,
    ): FacilityImage {
        $extension = strtolower($file->extension() ?: 'jpg');
        $path = $file->storeAs(
            'facilities/'.$facility->getKey(),
            Str::ulid()->toBase32().'.'.$extension,
            self::DISK,
        );

        if (! is_string($path)) {
            throw new RuntimeException('Gagal menyimpan gambar fasilitas.');
        }

        try {
            return DB::transaction(function () use ($facility, $path, $altText, $isCover): FacilityImage {
                $makeCover = $isCover || ! $this->imagesOf($facility)->contains('is_cover', true);

                if ($makeCover) {
                    $this->clearCover($facility);
                }

                $sortOrder = (int) $this->imagesOf($facility)->max('sort_order') + 1;

                return $facility->images()->create([
                    'path' => $path,
                    'alt_text' => $altText,
                    'sort_order' => $sortOrder,
                    'is_cover' => $makeCover,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }
    }

    /**
     * Jadikan gambar tertentu sebagai cover.
     */
    public function setCover(Facility $facility, FacilityImage $image): void
    {
        DB::transaction(function () use ($facility, $image): void {
            $this->clearCover($facility);

            $image->forceFill(['is_cover' => true])->save();
        });
    }

    /**
     * Hapus record gambar dan file-nya setelah transaksi sukses.
     */
    public function delete(Facility $facility, FacilityImage $image): void
    {
        $path = $image->path;
        $wasCover = $image->is_cover;

        DB::transaction(function () use ($facility, $image, $wasCover): void {
            $image->delete();

            if ($wasCover) {
                $next = $this->imagesOf($facility)->sortBy('sort_order')->first();

                $next?->forceFill(['is_cover' => true])->save();
            }
        });

        Storage::disk(self::DISK)->delete($path);
    }

    /**
     * Perbarui alt text gambar.
     */
    public function updateAltText(FacilityImage $image, ?string $altText): void
    {
        $image->forceFill(['alt_text' => $altText])->save();
    }

    /**
     * Atur ulang urutan gambar sesuai daftar ID yang dikirim.
     *
     * @param  array<int, int|string>  $ids
     */
    public function reorder(Facility $facility, array $ids): void
    {
        DB::transaction(function () use ($facility, $ids): void {
            $images = $this->imagesOf($facility)->whereIn('id', $ids)->keyBy('id');

            foreach (array_values($ids) as $position => $id) {
                $image = $images->get((int) $id);

                $image?->forceFill(['sort_order' => $position])->save();
            }
        });
    }

    /**
     * Semua gambar milik fasilitas.
     *
     * @return Collection<int, FacilityImage>
     */
    private function imagesOf(Facility $facility): Collection
    {
        return FacilityImage::query()
            ->where('facility_id', $facility->getKey())
            ->get();
    }

    /**
     * Lepas status cover dari semua gambar fasilitas.
     */
    private function clearCover(Facility $facility): void
    {
        FacilityImage::query()
            ->where('facility_id', $facility->getKey())
            ->where('is_cover', true)
            ->update(['is_cover' => false]);
    }
}
