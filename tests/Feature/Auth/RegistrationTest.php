<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertStatus(200);
});

test('new users can register', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@students.untidar.ac.id',
        'nim_nip' => '2024001111',
        'password' => 'P@ssword1',
        'password_confirmation' => 'P@ssword1',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    expect(User::where('email', 'test@students.untidar.ac.id')->exists())->toBeTrue();
});

test('new users can register with nim_nip', function () {
    $this->seed(RolePermissionSeeder::class);

    $this->post('/register', [
        'name' => 'Mahasiswa Baru',
        'email' => 'mahasiswa@students.untidar.ac.id',
        'nim_nip' => '2024001234',
        'password' => 'P@ssword1',
        'password_confirmation' => 'P@ssword1',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'mahasiswa@students.untidar.ac.id')->firstOrFail();

    expect($user->nim_nip)->toBe('2024001234')
        ->and($user->hasRole('User'))->toBeTrue()
        ->and($user->can('facility.manage'))->toBeFalse();
});

test('registration rejects duplicate email', function () {
    User::factory()->create(['email' => 'duplikat@students.untidar.ac.id']);

    $this->post('/register', [
        'name' => 'Duplikat',
        'email' => 'duplikat@students.untidar.ac.id',
        'nim_nip' => '2024002222',
        'password' => 'P@ssword1',
        'password_confirmation' => 'P@ssword1',
    ])->assertSessionHasErrors([
        'email' => 'Email sudah terdaftar. Gunakan email lain atau masuk jika ini akun Anda.',
    ]);

    $this->assertGuest();
});

test('registration shows readable Indonesian messages for built-in rules', function () {
    $this->post('/register', [
        'name' => '',
        'email' => '',
        'nim_nip' => '',
        'password' => '',
        'password_confirmation' => '',
    ])->assertSessionHasErrors([
        'name' => 'Kolom Nama wajib diisi.',
        'password' => 'Kolom Kata sandi wajib diisi.',
    ]);

    $this->assertGuest();
});

test('registration rejects email outside the student domain', function () {
    $this->post('/register', [
        'name' => 'Mahasiswa Salah Domain',
        'email' => 'mahasiswa@gmail.com',
        'nim_nip' => '2024003333',
        'password' => 'P@ssword1',
        'password_confirmation' => 'P@ssword1',
    ])->assertSessionHasErrors([
        'email' => 'Email wajib menggunakan domain @students.untidar.ac.id.',
    ]);

    $this->assertGuest();
    expect(User::where('email', 'mahasiswa@gmail.com')->exists())->toBeFalse();
});

test('registration normalizes an uppercase student email', function () {
    $this->post('/register', [
        'name' => 'Mahasiswa Kapital',
        'email' => 'KAPITAL@STUDENTS.UNTIDAR.AC.ID',
        'nim_nip' => '2024004444',
        'password' => 'P@ssword1',
        'password_confirmation' => 'P@ssword1',
    ])->assertRedirect(route('dashboard', absolute: false));

    expect(User::where('email', 'kapital@students.untidar.ac.id')->exists())->toBeTrue();
});

test('registration requires NPM / NIM', function () {
    $this->post('/register', [
        'name' => 'Tanpa NPM',
        'email' => 'tanpa@students.untidar.ac.id',
        'nim_nip' => '   ',
        'password' => 'P@ssword1',
        'password_confirmation' => 'P@ssword1',
    ])->assertSessionHasErrors([
        'nim_nip' => 'NPM / NIM wajib diisi.',
    ]);

    $this->assertGuest();
});

test('registration accepts passwords at the 5 and 18 character boundaries', function (string $password, string $email) {
    $this->post('/register', [
        'name' => 'Boundary User',
        'email' => $email,
        'nim_nip' => '2024005555',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
    expect(User::where('email', $email)->exists())->toBeTrue();
})->with([
    'minimum 5 characters' => ['Aa1!x', 'min5@students.untidar.ac.id'],
    'maximum 18 characters' => ['Aa1!xxxxxxxxxxxxxx', 'max18@students.untidar.ac.id'],
]);

test('registration rejects passwords that violate complexity or length rules', function (string $password, string $expectedMessage) {
    $this->post('/register', [
        'name' => 'Invalid Password User',
        'email' => 'invalidpass@students.untidar.ac.id',
        'nim_nip' => '2024006666',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertSessionHasErrors([
        'password' => $expectedMessage,
    ]);

    $this->assertGuest();
    expect(User::where('email', 'invalidpass@students.untidar.ac.id')->exists())->toBeFalse();
})->with([
    'shorter than 5 characters' => ['Aa1!', 'Kolom Kata sandi harus setidaknya 5 karakter.'],
    'longer than 18 characters' => ['Aa1!xxxxxxxxxxxxxxx', 'Kolom Kata sandi tidak boleh lebih dari 18 karakter.'],
    'missing uppercase letter' => ['aa1!x', 'Kolom Kata sandi harus memuat setidaknya satu huruf besar dan satu huruf kecil.'],
    'missing lowercase letter' => ['AA1!X', 'Kolom Kata sandi harus memuat setidaknya satu huruf besar dan satu huruf kecil.'],
    'missing number' => ['Aa!xx', 'Kolom Kata sandi harus memuat setidaknya satu angka.'],
    'missing special character' => ['Aa1xx', 'Kolom Kata sandi harus memuat setidaknya satu simbol.'],
]);
