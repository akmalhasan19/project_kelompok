<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

/**
 * Memulai session PHP native dengan opsi keamanan cookie.
 */
function mulaiSessionNative(): void
{
    if (session_status() === PHP_SESSION_NONE && ! headers_sent()) {
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Lax',
            // Tanpa cache limiter bawaan (no-store) agar halaman tetap memenuhi syarat bfcache.
            'cache_limiter' => '',
        ]);
    }

    if (! isset($_SESSION)) {
        $_SESSION = [];
    }
}

/**
 * Membuat atau mengambil token CSRF yang disimpan di $_SESSION.
 */
function buatTokenCsrf(): string
{
    mulaiSessionNative();

    if (empty($_SESSION['p10_csrf_token']) || ! is_string($_SESSION['p10_csrf_token'])) {
        $_SESSION['p10_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['p10_csrf_token'];
}

/**
 * Memvalidasi token CSRF dari form POST menggunakan hash_equals.
 */
function validasiTokenCsrf(?string $token): bool
{
    mulaiSessionNative();

    if (! is_string($token) || $token === '' || empty($_SESSION['p10_csrf_token'])) {
        return false;
    }

    return hash_equals((string) $_SESSION['p10_csrf_token'], $token);
}

/**
 * Menghasilkan hash kata sandi menggunakan password_hash().
 */
function buatHashPassword(string $kataSandi): string
{
    return password_hash($kataSandi, PASSWORD_DEFAULT);
}

/**
 * Mencari akun pengguna terdaftar dari tabel users di basis data.
 *
 * @return array{id: int, name: string, email: string, password: string}|null
 */
function cariAkunDatabase(string $email): ?array
{
    $baris = DB::table('users')
        ->select(['id', 'name', 'email', 'password'])
        ->where('email', $email)
        ->first();

    if ($baris === null) {
        return null;
    }

    return [
        'id' => (int) $baris->id,
        'name' => (string) $baris->name,
        'email' => (string) $baris->email,
        'password' => (string) $baris->password,
    ];
}

const BATAS_PERCOBAAN_LOGIN = 5;
const JEDA_KUNCI_LOGIN = 60; // detik

/**
 * Status percobaan login pada jendela waktu berjalan.
 *
 * @return array{jumlah: int, mulai: int}
 */
function statusPercobaanLogin(): array
{
    mulaiSessionNative();
    $data = $_SESSION['p10_login_percobaan'] ?? null;

    if (! is_array($data) || (time() - (int) ($data['mulai'] ?? 0)) > JEDA_KUNCI_LOGIN) {
        return ['jumlah' => 0, 'mulai' => time()];
    }

    return [
        'jumlah' => (int) ($data['jumlah'] ?? 0),
        'mulai' => (int) ($data['mulai'] ?? time()),
    ];
}

function catatPercobaanLoginGagal(): void
{
    mulaiSessionNative();
    $data = statusPercobaanLogin();
    $_SESSION['p10_login_percobaan'] = [
        'jumlah' => $data['jumlah'] + 1,
        'mulai' => $data['mulai'],
    ];
}

/**
 * Memproses login dengan password_verify() dan session_regenerate_id().
 *
 * @return array{berhasil: bool, galat: array<string, string>, lama: array{email: string}}
 */
function prosesLoginPertemuan10(array $post): array
{
    mulaiSessionNative();

    $email = trim((string) ($post['email'] ?? ''));
    $kataSandi = (string) ($post['password'] ?? '');
    $galat = [];

    if ($email === '') {
        $galat['email'] = 'Email wajib diisi.';
    } elseif (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $galat['email'] = 'Format email tidak valid.';
    }

    if ($kataSandi === '') {
        $galat['password'] = 'Kata sandi wajib diisi.';
    }

    if ($galat !== []) {
        return [
            'berhasil' => false,
            'galat' => $galat,
            'lama' => ['email' => $email],
        ];
    }

    $percobaan = statusPercobaanLogin();
    if ($percobaan['jumlah'] >= BATAS_PERCOBAAN_LOGIN) {
        $sisa = max(1, JEDA_KUNCI_LOGIN - (time() - $percobaan['mulai']));

        return [
            'berhasil' => false,
            'galat' => ['umum' => 'Terlalu banyak percobaan login. Coba lagi dalam '.$sisa.' detik.'],
            'lama' => ['email' => $email],
        ];
    }

    $akun = cariAkunDatabase($email);
    if ($akun === null || ! password_verify($kataSandi, $akun['password'])) {
        catatPercobaanLoginGagal();

        return [
            'berhasil' => false,
            'galat' => ['email' => 'Email atau kata sandi tidak cocok dengan akun terdaftar.'],
            'lama' => ['email' => $email],
        ];
    }

    if (session_status() === PHP_SESSION_ACTIVE && ! headers_sent()) {
        session_regenerate_id(true);
    }
    unset($_SESSION['p10_login_percobaan']);
    $_SESSION['p10_user'] = [
        'id' => $akun['id'],
        'name' => $akun['name'],
        'email' => $akun['email'],
    ];
    $_SESSION['p10_csrf_token'] = bin2hex(random_bytes(32));

    return [
        'berhasil' => true,
        'galat' => [],
        'lama' => ['email' => ''],
    ];
}

/**
 * Menghapus status login dari $_SESSION dan meregenerasi ID session.
 */
function prosesLogoutPertemuan10(): void
{
    mulaiSessionNative();

    unset($_SESSION['p10_user']);

    if (session_status() === PHP_SESSION_ACTIVE && ! headers_sent()) {
        session_regenerate_id(true);
    }

    $_SESSION['p10_csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Mengambil data pengguna yang sedang login di $_SESSION, atau null jika belum login.
 *
 * @return array{id: int, name: string, email: string}|null
 */
function penggunaAktifPertemuan10(): ?array
{
    mulaiSessionNative();

    if (! isset($_SESSION['p10_user']) || ! is_array($_SESSION['p10_user'])) {
        return null;
    }

    return $_SESSION['p10_user'];
}

/**
 * Mengecek apakah pengguna sudah login pada modul Pertemuan 10.
 */
function sudahLoginPertemuan10(): bool
{
    return penggunaAktifPertemuan10() !== null;
}

/**
 * Menyimpan flash message satu kali pakai di $_SESSION.
 */
function setFlashPertemuan10(string $tipe, string $pesan): void
{
    mulaiSessionNative();

    $_SESSION['p10_flash'] = [
        'tipe' => $tipe,
        'pesan' => $pesan,
    ];
}

/**
 * Mengambil dan langsung menghapus flash message dari $_SESSION (pola PRG).
 *
 * @return array{tipe: string, pesan: string}|null
 */
function ambilFlashPertemuan10(): ?array
{
    mulaiSessionNative();

    if (! isset($_SESSION['p10_flash']) || ! is_array($_SESSION['p10_flash'])) {
        return null;
    }

    $flash = $_SESSION['p10_flash'];
    unset($_SESSION['p10_flash']);

    return [
        'tipe' => (string) ($flash['tipe'] ?? 'info'),
        'pesan' => (string) ($flash['pesan'] ?? ''),
    ];
}

/**
 * Membaca dan memvalidasi preferensi tema dari $_COOKIE.
 */
function ambilTemaCookie(): string
{
    $tema = (string) ($_COOKIE['p10_tema'] ?? 'terang');

    return in_array($tema, ['terang', 'gelap'], true) ? $tema : 'terang';
}

/**
 * Menyimpan preferensi tema pengguna ke cookie dengan httponly dan samesite.
 */
function simpanTemaCookie(string $tema): bool
{
    if (! in_array($tema, ['terang', 'gelap'], true)) {
        return false;
    }

    if (! headers_sent()) {
        setcookie('p10_tema', $tema, [
            'expires' => time() + (60 * 60 * 24 * 30),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    $_COOKIE['p10_tema'] = $tema;

    return true;
}
