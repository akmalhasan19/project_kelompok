<?php

namespace Database\Seeders;

use App\Models\BlackoutDate;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\FacilityType;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FacilitySeeder extends Seeder
{
    /**
     * Seed master fasilitas demo yang realistis.
     */
    public function run(): void
    {
        $buildings = [
            'GDG-A' => [
                'name' => 'Gedung A — Fakultas Teknik',
                'address' => 'Jl. Kampus Merdeka No. 1',
            ],
            'GDG-B' => [
                'name' => 'Gedung B — Fakultas MIPA',
                'address' => 'Jl. Kampus Merdeka No. 3',
            ],
            'GDG-C' => [
                'name' => 'Gedung C — Serbaguna',
                'address' => 'Jl. Kampus Merdeka No. 7',
            ],
        ];

        $buildingModels = [];

        foreach ($buildings as $code => $attributes) {
            $buildingModels[$code] = Building::updateOrCreate(
                ['code' => $code],
                [...$attributes, 'is_active' => true],
            );
        }

        $types = [
            'ruang-kelas' => [
                'name' => 'Ruang Kelas',
                'default_buffer_minutes' => 15,
                'default_min_duration_minutes' => 60,
                'default_max_duration_minutes' => 180,
                'default_min_notice_hours' => 2,
                'default_max_advance_days' => 14,
                'default_weekly_quota' => 3,
                'requires_approval' => true,
            ],
            'laboratorium' => [
                'name' => 'Laboratorium',
                'default_buffer_minutes' => 15,
                'default_min_duration_minutes' => 60,
                'default_max_duration_minutes' => 240,
                'default_min_notice_hours' => 4,
                'default_max_advance_days' => 14,
                'default_weekly_quota' => 2,
                'requires_approval' => true,
            ],
            'aula' => [
                'name' => 'Aula',
                'default_buffer_minutes' => 30,
                'default_min_duration_minutes' => 120,
                'default_max_duration_minutes' => 480,
                'default_min_notice_hours' => 24,
                'default_max_advance_days' => 30,
                'default_weekly_quota' => 1,
                'requires_approval' => true,
            ],
            'lapangan' => [
                'name' => 'Lapangan',
                'default_buffer_minutes' => 0,
                'default_min_duration_minutes' => 60,
                'default_max_duration_minutes' => 240,
                'default_min_notice_hours' => 2,
                'default_max_advance_days' => 7,
                'default_weekly_quota' => 2,
                'requires_approval' => false,
            ],
        ];

        $typeModels = [];

        foreach ($types as $slug => $attributes) {
            $typeModels[$slug] = FacilityType::updateOrCreate(
                ['slug' => $slug],
                [...$attributes, 'booking_strategy' => FacilityType::STRATEGY_INTERVAL, 'is_active' => true],
            );
        }

        $standardHours = [
            0 => [null, null, true],
            1 => ['07:00', '21:00', false],
            2 => ['07:00', '21:00', false],
            3 => ['07:00', '21:00', false],
            4 => ['07:00', '21:00', false],
            5 => ['07:00', '21:00', false],
            6 => ['08:00', '17:00', false],
        ];

        $overnightHours = [
            0 => [null, null, true],
            1 => ['08:00', '02:00', false],
            2 => ['08:00', '02:00', false],
            3 => ['08:00', '02:00', false],
            4 => ['08:00', '02:00', false],
            5 => ['08:00', '02:00', false],
            6 => ['08:00', '02:00', false],
        ];

        $fieldHours = [
            0 => ['06:00', '18:00', false],
            1 => ['06:00', '22:00', false],
            2 => ['06:00', '22:00', false],
            3 => ['06:00', '22:00', false],
            4 => ['06:00', '22:00', false],
            5 => ['06:00', '22:00', false],
            6 => ['06:00', '22:00', false],
        ];

        $facilities = [
            [
                'building' => 'GDG-A',
                'type' => 'ruang-kelas',
                'code' => 'A-201',
                'name' => 'Ruang Kelas A-201',
                'description' => 'Ruang kelas ber-AC dengan proyektor dan papan tulis, cocok untuk kuliah dan diskusi kelompok.',
                'capacity' => 40,
                'hours' => $standardHours,
            ],
            [
                'building' => 'GDG-A',
                'type' => 'laboratorium',
                'code' => 'A-LAB1',
                'name' => 'Lab Komputer A',
                'description' => 'Laboratorium komputer 30 unit dengan jaringan kabel dan proyektor.',
                'capacity' => 30,
                'rules' => ['buffer_minutes' => 20, 'min_notice_hours' => 4, 'weekly_quota' => 2],
                'hours' => $standardHours,
            ],
            [
                'building' => 'GDG-B',
                'type' => 'laboratorium',
                'code' => 'B-LAB2',
                'name' => 'Laboratorium Jaringan',
                'description' => 'Lab jaringan dengan perangkat router dan switch untuk praktikum malam.',
                'capacity' => 24,
                'hours' => $overnightHours,
            ],
            [
                'building' => 'GDG-B',
                'type' => 'ruang-kelas',
                'code' => 'B-101',
                'name' => 'Ruang Kelas B-101',
                'description' => 'Ruang kelas dasar tanpa gambar contoh, dipakai untuk uji katalog.',
                'capacity' => 36,
                'hours' => $standardHours,
            ],
            [
                'building' => 'GDG-C',
                'type' => 'aula',
                'code' => 'C-AULA',
                'name' => 'Aula Serbaguna',
                'description' => 'Aula berkapasitas besar untuk seminar, wisuda, dan kegiatan kampus.',
                'capacity' => 300,
                'hours' => $standardHours,
                'images' => 3,
                'blackout' => true,
            ],
            [
                'building' => 'GDG-C',
                'type' => 'lapangan',
                'code' => 'C-LAP',
                'name' => 'Lapangan Futsal',
                'description' => 'Lapangan futsal outdoor dengan pencahayaan malam.',
                'capacity' => 22,
                'rules' => ['requires_approval' => false],
                'hours' => $fieldHours,
            ],
        ];

        foreach ($facilities as $data) {
            $facility = Facility::updateOrCreate(
                [
                    'building_id' => $buildingModels[$data['building']]->id,
                    'code' => $data['code'],
                ],
                [
                    'facility_type_id' => $typeModels[$data['type']]->id,
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'capacity' => $data['capacity'],
                    'buffer_minutes' => null,
                    'min_duration_minutes' => null,
                    'max_duration_minutes' => null,
                    'min_notice_hours' => null,
                    'max_advance_days' => null,
                    'weekly_quota' => null,
                    'requires_approval' => null,
                    ...($data['rules'] ?? []),
                    'is_active' => true,
                ],
            );

            $this->seedOperatingHours($facility, $data['hours']);

            if (isset($data['images'])) {
                $this->seedImages($facility, (int) $data['images']);
            }

            if ($data['blackout'] ?? false) {
                $this->seedBlackout($facility);
            }
        }
    }

    /**
     * @param  array<int, array{0: string|null, 1: string|null, 2: bool}>  $hours
     */
    private function seedOperatingHours(Facility $facility, array $hours): void
    {
        foreach ($hours as $day => [$opensAt, $closesAt, $isClosed]) {
            $facility->operatingHours()->updateOrCreate(
                ['day_of_week' => $day],
                [
                    'opens_at' => $isClosed ? '00:00' : $opensAt,
                    'closes_at' => $isClosed ? '00:00' : $closesAt,
                    'is_closed' => $isClosed,
                ],
            );
        }
    }

    private function seedImages(Facility $facility, int $count): void
    {
        $colors = [
            [29, 78, 216],
            [13, 148, 136],
            [180, 83, 9],
        ];

        for ($index = 0; $index < $count; $index++) {
            $path = "facilities/demo/{$facility->code}-".($index + 1).'.png';
            [$red, $green, $blue] = $colors[$index % count($colors)];

            if (! $this->storePlaceholder($path, $red, $green, $blue)) {
                continue;
            }

            FacilityImage::updateOrCreate(
                ['facility_id' => $facility->id, 'path' => $path],
                [
                    'alt_text' => $facility->name.' — foto '.($index + 1),
                    'sort_order' => $index,
                    'is_cover' => $index === 0,
                ],
            );
        }
    }

    private function seedBlackout(Facility $facility): void
    {
        $startsAt = Carbon::parse('next sunday 08:00', 'Asia/Jakarta');
        $endsAt = $startsAt->copy()->addHours(4);

        BlackoutDate::updateOrCreate(
            [
                'facility_id' => $facility->id,
                'title' => 'Perawatan panggung',
            ],
            [
                'starts_at' => $startsAt->copy()->utc(),
                'ends_at' => $endsAt->utc(),
                'reason' => 'Pengecekan rutin tata suara dan panggung.',
            ],
        );
    }

    /**
     * Buat gambar placeholder demo pada disk publik.
     *
     * @return bool False bila disk tidak tersedia, agar seeding katalog tetap berjalan.
     */
    private function storePlaceholder(string $path, int $red, int $green, int $blue): bool
    {
        try {
            $disk = Storage::disk('public');

            if ($disk->exists($path)) {
                return true;
            }

            $fallback = (string) base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
                true,
            );

            if (! function_exists('imagecreatetruecolor')) {
                return $disk->put($path, $fallback);
            }

            $image = imagecreatetruecolor(960, 540);

            if ($image === false) {
                return $disk->put($path, $fallback);
            }

            for ($y = 0; $y < 540; $y++) {
                $ratio = $y / 540;
                $color = imagecolorallocate(
                    $image,
                    (int) round($red * (1 - $ratio) + 248 * $ratio),
                    (int) round($green * (1 - $ratio) + 250 * $ratio),
                    (int) round($blue * (1 - $ratio) + 252 * $ratio),
                );

                if ($color !== false) {
                    imageline($image, 0, $y, 960, $y, $color);
                }
            }

            ob_start();
            imagepng($image);
            $binary = ob_get_clean();
            imagedestroy($image);

            if (! is_string($binary)) {
                return false;
            }

            return $disk->put($path, $binary);
        } catch (Throwable) {
            return false;
        }
    }
}
