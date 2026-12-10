<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

test('user can upload a jpg, png, or webp profile picture and it is stored as webp', function (string $filename) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image($filename, 200, 200),
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $path = $user->refresh()->avatar_path;

    expect($path)
        ->toStartWith('avatars/'.$user->id.'/')
        ->toEndWith('.webp');
    expect($path)->not->toContain('foto profilku');

    Storage::disk('public')->assertExists($path);

    $contents = (string) Storage::disk('public')->get($path);
    $imageInfo = getimagesizefromstring($contents);

    expect($contents)->toStartWith('RIFF')
        ->and($contents)->toContain('WEBP')
        ->and($imageInfo['mime'] ?? null)->toBe('image/webp');
})->with([
    'jpg' => ['foto profilku.jpg'],
    'jpeg' => ['foto profilku.jpeg'],
    'png' => ['foto profilku.png'],
    'webp' => ['foto profilku.webp'],
]);

test('replacing a profile picture deletes the previous file', function () {
    $user = User::factory()->create();
    $previousPath = 'avatars/'.$user->id.'/lama.webp';

    $user->forceFill(['avatar_path' => $previousPath])->save();
    Storage::disk('public')->put($previousPath, 'gambar lama');

    $this->actingAs($user)
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('baru.png', 200, 200),
        ])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->avatar_path)
        ->not->toBe($previousPath)
        ->toEndWith('.webp');

    Storage::disk('public')->assertMissing($previousPath);
    Storage::disk('public')->assertExists($user->avatar_path);
});

test('a real image with a disguised double extension is rejected and nothing is stored', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('shell.php.jpg', 200, 200),
        ])
        ->assertSessionHasErrors('avatar')
        ->assertRedirect('/profile');

    expect($user->refresh()->avatar_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('an executable script renamed as an image is rejected and nothing is stored', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->create('shell.php.jpg', 10, 'application/x-php'),
        ])
        ->assertSessionHasErrors('avatar')
        ->assertRedirect('/profile');

    expect($user->refresh()->avatar_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('an image whose extension does not match its contents is rejected', function () {
    $user = User::factory()->create();
    $png = UploadedFile::fake()->image('asli.png', 200, 200);
    $mismatched = new UploadedFile($png->getRealPath(), 'palsu.jpg', null, null, true);

    $this->actingAs($user)
        ->from('/profile')
        ->post(route('profile.avatar.update'), ['avatar' => $mismatched])
        ->assertSessionHasErrors('avatar')
        ->assertRedirect('/profile');

    expect($user->refresh()->avatar_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('script appended to a real image is stripped by the webp re-encoding', function () {
    $user = User::factory()->create();
    $jpeg = UploadedFile::fake()->image('foto.jpg', 200, 200);
    $temporaryPath = tempnam(sys_get_temp_dir(), 'avatar-polyglot-');
    file_put_contents($temporaryPath, (string) file_get_contents($jpeg->getRealPath()));
    file_put_contents($temporaryPath, "\n<?php echo 'payload'; ?>", FILE_APPEND);
    $polyglot = new UploadedFile($temporaryPath, 'foto.jpg', null, null, true);

    try {
        $this->actingAs($user)
            ->post(route('profile.avatar.update'), ['avatar' => $polyglot])
            ->assertSessionHasNoErrors();
    } finally {
        @unlink($temporaryPath);
    }

    $path = $user->refresh()->avatar_path;
    $contents = (string) Storage::disk('public')->get($path);

    expect($path)->toEndWith('.webp')
        ->and($contents)->not->toContain('payload')
        ->and($contents)->not->toContain('<?php')
        ->and(getimagesizefromstring($contents)['mime'] ?? null)->toBe('image/webp');
});

test('a gif image is rejected even though it is a valid image', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('animasi.gif', 200, 200),
        ])
        ->assertSessionHasErrors('avatar')
        ->assertRedirect('/profile');

    expect($user->refresh()->avatar_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('a profile picture larger than two megabytes is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('besar.jpg', 200, 200)->size(3000),
        ])
        ->assertSessionHasErrors('avatar')
        ->assertRedirect('/profile');

    expect($user->refresh()->avatar_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('a profile picture smaller than 64 pixels is rejected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/profile')
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('kecil.jpg', 32, 32),
        ])
        ->assertSessionHasErrors('avatar')
        ->assertRedirect('/profile');

    expect($user->refresh()->avatar_path)->toBeNull()
        ->and(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('transparency in a png profile picture is preserved in the webp result', function () {
    $user = User::factory()->create();
    $image = imagecreatetruecolor(200, 200);
    imagealphablending($image, false);
    imagesavealpha($image, true);
    imagefilledrectangle($image, 0, 0, 200, 200, imagecolorallocatealpha($image, 0, 0, 0, 127));

    $temporaryPath = tempnam(sys_get_temp_dir(), 'avatar-alpha-');
    imagepng($image, $temporaryPath);
    imagedestroy($image);
    $transparentPng = new UploadedFile($temporaryPath, 'transparan.png', null, null, true);

    try {
        $this->actingAs($user)
            ->post(route('profile.avatar.update'), ['avatar' => $transparentPng])
            ->assertSessionHasNoErrors();
    } finally {
        @unlink($temporaryPath);
    }

    $decoded = imagecreatefromstring((string) Storage::disk('public')->get($user->refresh()->avatar_path));
    $alpha = imagecolorsforindex($decoded, imagecolorat($decoded, 100, 100))['alpha'];
    imagedestroy($decoded);

    expect($alpha)->toBeGreaterThan(0);
});

test('guests cannot upload a profile picture', function () {
    $this->post(route('profile.avatar.update'), [
        'avatar' => UploadedFile::fake()->image('foto.jpg', 200, 200),
    ])->assertRedirect('/login');

    expect(Storage::disk('public')->allFiles())->toBeEmpty();
});

test('the avatar url is shared with inertia when a profile picture exists', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('foto.jpg', 200, 200),
        ])
        ->assertSessionHasNoErrors();

    $user->refresh();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn ($page) => $page
            ->where('auth.user.avatar_path', $user->avatar_path)
            ->where('auth.user.avatar_url', $user->avatarUrl()));
});
