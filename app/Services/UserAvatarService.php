<?php

namespace App\Services;

use App\Models\User;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class UserAvatarService
{
    public const DISK = 'public';

    private const MAX_DIMENSION = 1024;

    private const WEBP_QUALITY = 82;

    /**
     * Konversi gambar yang diunggah menjadi WebP, simpan sebagai avatar baru,
     * lalu hapus berkas avatar lama.
     *
     * Nama file hasil selalu dibuat server (ULID + `.webp`) dari data gambar
     * yang di-re-encode, tidak pernah memakai nama file kiriman pengguna.
     * Re-encode juga membuang data yang menempel pada gambar asli, seperti
     * script yang disisipkan di akhir file gambar (polyglot).
     */
    public function replaceAvatar(User $user, UploadedFile $file): string
    {
        $encoded = $this->convertToWebp($file);

        $path = 'avatars/'.$user->getKey().'/'.Str::ulid()->toBase32().'.webp';

        if (! Storage::disk(self::DISK)->put($path, $encoded)) {
            throw new RuntimeException('Gagal menyimpan foto profil.');
        }

        $previousPath = $user->avatar_path;

        try {
            $user->forceFill(['avatar_path' => $path])->save();
        } catch (Throwable $exception) {
            Storage::disk(self::DISK)->delete($path);

            throw $exception;
        }

        if (is_string($previousPath) && $previousPath !== $path
            && str_starts_with($previousPath, 'avatars/')) {
            Storage::disk(self::DISK)->delete($previousPath);
        }

        return $path;
    }

    /**
     * Decode gambar berdasarkan MIME type yang terdeteksi dari isinya, lalu
     * encode ulang hasilnya sebagai WebP.
     */
    private function convertToWebp(UploadedFile $file): string
    {
        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromjpeg')
            || ! function_exists('imagecreatefrompng') || ! function_exists('imagecreatefromwebp')) {
            throw new RuntimeException('Server tidak mendukung konversi gambar ke WebP.');
        }

        $filePath = $file->getRealPath();

        if ($filePath === false) {
            throw new RuntimeException('Berkas foto profil tidak dapat dibaca.');
        }

        $image = match ($file->getMimeType()) {
            'image/jpeg' => imagecreatefromjpeg($filePath),
            'image/png' => imagecreatefrompng($filePath),
            'image/webp' => imagecreatefromwebp($filePath),
            default => throw new RuntimeException('Format foto profil tidak didukung.'),
        };

        if ($image === false) {
            throw new RuntimeException('Foto profil tidak dapat diproses.');
        }

        try {
            $image = $this->correctOrientation($image, $filePath, (string) $file->getMimeType());
            $resized = $this->resize($image);

            try {
                ob_start();
                $encoded = imagewebp($resized, null, self::WEBP_QUALITY);
                $contents = ob_get_clean();
            } catch (Throwable $exception) {
                ob_end_clean();

                throw $exception;
            }

            if ($encoded === false || $contents === false || $contents === '') {
                throw new RuntimeException('Foto profil gagal dikonversi ke WebP.');
            }

            return $contents;
        } finally {
            if (isset($resized) && $resized !== $image) {
                imagedestroy($resized);
            }

            imagedestroy($image);
        }
    }

    /**
     * Putar gambar JPEG mengikuti orientasi EXIF dari kamera ponsel.
     */
    private function correctOrientation(GdImage $image, string $filePath, string $mimeType): GdImage
    {
        if ($mimeType !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($filePath);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3 => 180.0,
            6 => -90.0,
            8 => 90.0,
            default => 0.0,
        };

        if ($angle === 0.0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    /**
     * Salin gambar ke kanvas baru (memperkecil bila melebihi batas avatar)
     * dengan mempertahankan rasio aspek dan kanal alpha (transparansi).
     */
    private function resize(GdImage $image): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1.0, self::MAX_DIMENSION / max($width, $height));

        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);

        if ($canvas === false) {
            throw new RuntimeException('Foto profil tidak dapat diproses ulang.');
        }

        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefilledrectangle($canvas, 0, 0, $newWidth, $newHeight, $transparent);
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }
}
