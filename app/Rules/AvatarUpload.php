<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Validasi nama file dan kecocokan ekstensi terhadap isi file avatar.
 *
 * Aturan ini menolak nama berekstensi ganda yang berbahaya (mis. `shell.php.jpg`),
 * pemisah path, dan file yang ekstensi namanya tidak cocok dengan MIME type
 * yang terdeteksi dari isi file (mis. isi PNG bernama `foto.jpg`).
 */
class AvatarUpload implements ValidationRule
{
    /** @var list<string> */
    public const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * @var array<string, string>
     */
    private const EXTENSION_MIME_TYPES = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ];

    /** @var list<string> */
    private const DANGEROUS_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'phps', 'phtml', 'phar',
        'asp', 'aspx', 'jsp', 'jspx', 'cgi', 'pl', 'py', 'pyc', 'rb',
        'sh', 'bash', 'zsh', 'exe', 'com', 'bat', 'cmd', 'scr', 'msi',
        'dll', 'so', 'html', 'htm', 'xhtml', 'shtml', 'xml', 'svg', 'js',
        'mjs', 'jar', 'war', 'swf', 'htaccess',
    ];

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile) {
            return;
        }

        $originalName = $value->getClientOriginalName();

        if ($originalName === '' || trim($originalName) !== $originalName
            || str_contains($originalName, "\0")
            || str_contains($originalName, '/')
            || str_contains($originalName, '\\')
            || str_ends_with($originalName, '.')) {
            $fail('Nama file foto tidak valid.');

            return;
        }

        $segments = explode('.', strtolower($originalName));

        if (count($segments) < 2 || $segments[0] === '') {
            $fail('Foto profil harus berupa gambar JPG, JPEG, PNG, atau WebP.');

            return;
        }

        $extension = $segments[count($segments) - 1];
        $innerExtensions = array_slice($segments, 1, -1);

        if (array_intersect($innerExtensions, self::DANGEROUS_EXTENSIONS) !== []) {
            $fail('Nama file foto mengandung ekstensi berbahaya. Gunakan nama file biasa tanpa ekstensi ganda, misalnya foto.jpg.');

            return;
        }

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            $fail('Foto profil harus berupa gambar JPG, JPEG, PNG, atau WebP.');

            return;
        }

        $detectedMimeType = strtolower((string) $value->getMimeType());

        if ($detectedMimeType !== '' && $detectedMimeType !== self::EXTENSION_MIME_TYPES[$extension]) {
            $fail('Ekstensi foto tidak cocok dengan isi gambarnya. Unggah ulang file gambar yang asli.');

            return;
        }
    }
}
