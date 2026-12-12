<?php

namespace Database\Seeders;

use App\Enums\FacilityAmenity;
use App\Models\BlackoutDate;
use App\Models\Building;
use App\Models\Facility;
use App\Models\FacilityImage;
use App\Models\FacilityType;
use App\Models\OperatingHour;
use App\Services\CatalogCacheService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class FacilitySeeder extends Seeder
{
    /**
     * Seed gedung dan ruangan Universitas Tidar.
     *
     * Nama gedung dan kode ruangan bersumber dari laman resmi Universitas Tidar
     * (Lokasi Kampus, Fasilitas, dan denah ruangan SMUT/SMODS 2026). Kapasitas,
     * jam operasional, dan aturan peminjaman menjadi nilai awal yang dapat
     * disesuaikan oleh Super Admin melalui panel administrasi.
     */
    public function run(): void
    {
        $tuguranAddress = 'Kampus Tuguran, Jl. Kapten Suparman 39, Potrobangsan, Magelang Utara, Jawa Tengah 56116';
        $sidotopoAddress = 'Kampus Sidotopo, Jl. Barito 2, Kedungsari, Magelang Utara, Kota Magelang, Jawa Tengah 56114';

        $buildings = [
            'TUG-AUD' => [
                'name' => 'Gedung Auditorium Dr. H. Suwarsono',
                'address' => $tuguranAddress,
            ],
            'TUG-PER' => [
                'name' => 'Perpustakaan Pusat Kampus Tuguran',
                'address' => $tuguranAddress,
            ],
            'TUG-FEK' => [
                'name' => 'Gedung Fakultas Ekonomi',
                'address' => $tuguranAddress,
            ],
            'TUG-FKIP' => [
                'name' => 'Gedung Fakultas Keguruan dan Ilmu Pendidikan',
                'address' => $tuguranAddress,
            ],
            'TUG-FT' => [
                'name' => 'Gedung Fakultas Teknik',
                'address' => $tuguranAddress,
            ],
            'TUG-OLR' => [
                'name' => 'Lapangan Olah Raga Kampus Tuguran',
                'address' => $tuguranAddress,
            ],
            'SID-REK' => [
                'name' => 'Gedung Rektorat Pakuning Ilmu Tanah Jawi',
                'address' => $sidotopoAddress,
            ],
            'SID-FAP' => [
                'name' => 'Gedung Fakultas Pertanian',
                'address' => $sidotopoAddress,
            ],
            'SID-FIS' => [
                'name' => 'Gedung Fakultas Ilmu Sosial dan Ilmu Politik',
                'address' => $sidotopoAddress,
            ],
            'SID-LABT' => [
                'name' => 'Gedung Laboratorium Terpadu',
                'address' => $sidotopoAddress,
            ],
            'SID-LABR' => [
                'name' => 'Gedung Laboratorium Rekayasa',
                'address' => $sidotopoAddress,
            ],
        ];

        $now = now();
        $buildingRows = [];

        foreach ($buildings as $code => $attributes) {
            $buildingRows[] = [
                'code' => $code,
                'name' => $attributes['name'],
                'address' => $attributes['address'],
                'is_active' => true,
                'deleted_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        $types = [
            'ruang-kelas' => [
                'name' => 'Ruang Kelas',
                'default_buffer_minutes' => 15,
                'default_min_duration_minutes' => 30,
                'default_max_duration_minutes' => 180,
                'default_min_notice_hours' => 2,
                'default_max_advance_days' => 14,
                'default_weekly_quota' => 3,
                'requires_approval' => true,
            ],
            'laboratorium' => [
                'name' => 'Laboratorium',
                'default_buffer_minutes' => 15,
                'default_min_duration_minutes' => 30,
                'default_max_duration_minutes' => 240,
                'default_min_notice_hours' => 4,
                'default_max_advance_days' => 14,
                'default_weekly_quota' => 2,
                'requires_approval' => true,
            ],
            'aula' => [
                'name' => 'Aula',
                'default_buffer_minutes' => 30,
                'default_min_duration_minutes' => 30,
                'default_max_duration_minutes' => 480,
                'default_min_notice_hours' => 24,
                'default_max_advance_days' => 30,
                'default_weekly_quota' => 1,
                'requires_approval' => true,
            ],
            'lapangan' => [
                'name' => 'Lapangan',
                'default_buffer_minutes' => 0,
                'default_min_duration_minutes' => 30,
                'default_max_duration_minutes' => 240,
                'default_min_notice_hours' => 2,
                'default_max_advance_days' => 7,
                'default_weekly_quota' => 2,
                'requires_approval' => false,
            ],
            'ruang-seminar' => [
                'name' => 'Ruang Seminar',
                'default_buffer_minutes' => 15,
                'default_min_duration_minutes' => 30,
                'default_max_duration_minutes' => 240,
                'default_min_notice_hours' => 4,
                'default_max_advance_days' => 14,
                'default_weekly_quota' => 2,
                'requires_approval' => true,
            ],
            'perpustakaan' => [
                'name' => 'Ruang Baca Perpustakaan',
                'default_buffer_minutes' => 0,
                'default_min_duration_minutes' => 30,
                'default_max_duration_minutes' => 180,
                'default_min_notice_hours' => 2,
                'default_max_advance_days' => 7,
                'default_weekly_quota' => 3,
                'requires_approval' => false,
            ],
            'studio' => [
                'name' => 'Studio',
                'default_buffer_minutes' => 15,
                'default_min_duration_minutes' => 30,
                'default_max_duration_minutes' => 240,
                'default_min_notice_hours' => 4,
                'default_max_advance_days' => 14,
                'default_weekly_quota' => 1,
                'requires_approval' => true,
            ],
        ];

        $typeRows = [];

        foreach ($types as $slug => $attributes) {
            $typeRows[] = [
                ...$attributes,
                'slug' => $slug,
                'booking_strategy' => FacilityType::STRATEGY_INTERVAL,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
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
                'building' => 'TUG-AUD',
                'type' => 'aula',
                'code' => 'AUD-SUWARSONO',
                'name' => 'Aula Auditorium Dr. H. Suwarsono',
                'description' => 'Aula utama Kampus Tuguran dengan arsitektur atap limasan untuk wisuda, seminar, dan pertunjukan.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Accessible->value,
                    FacilityAmenity::Stage->value,
                ],
                'capacity' => 500,
                'hours' => $standardHours,
                'images' => 3,
                'blackout' => true,
            ],
            [
                'building' => 'TUG-PER',
                'type' => 'perpustakaan',
                'code' => 'PERP-01',
                'name' => 'Ruang Baca Perpustakaan Pusat',
                'description' => 'Ruang baca dan diskusi di Perpustakaan Pusat Kampus Tuguran.',
                'amenities' => [
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Accessible->value,
                ],
                'capacity' => 80,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FEK',
                'type' => 'ruang-kelas',
                'code' => 'FE-A2A1',
                'name' => 'Ruang Kuliah A-2A.1',
                'description' => 'Ruang kuliah lantai 2A Gedung Fakultas Ekonomi sesuai denah resmi Untidar.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 40,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FEK',
                'type' => 'ruang-kelas',
                'code' => 'FE-A4A3',
                'name' => 'Ruang Kuliah A-4A.3',
                'description' => 'Ruang kuliah lantai 4A Gedung Fakultas Ekonomi sesuai denah resmi Untidar.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 40,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FEK',
                'type' => 'laboratorium',
                'code' => 'FE-3A4',
                'name' => 'Ruang Lab Komputer FE 3A.4',
                'description' => 'Laboratorium komputer Fakultas Ekonomi di lantai 3A untuk praktikum dan simulasi.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Computer->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 30,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FEK',
                'type' => 'ruang-seminar',
                'code' => 'FE-RAPAT',
                'name' => 'Ruang Rapat Fakultas Ekonomi',
                'description' => 'Ruang rapat di lantai 2A Gedung Fakultas Ekonomi untuk pertemuan dan seminar kecil.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 25,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FKIP',
                'type' => 'ruang-kelas',
                'code' => 'FKIP-1201',
                'name' => 'Ruang Kuliah 1.2.01',
                'description' => 'Ruang kuliah lantai 2 Gedung FKIP sesuai denah resmi Untidar.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 40,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FKIP',
                'type' => 'ruang-kelas',
                'code' => 'FKIP-1205',
                'name' => 'Ruang Kuliah 1.2.05',
                'description' => 'Ruang kuliah lantai 2 Gedung FKIP sesuai denah resmi Untidar.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 40,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FKIP',
                'type' => 'laboratorium',
                'code' => 'FKIP-MPRA',
                'name' => 'Ruang Lab MPRA FKIP Lt. 2',
                'description' => 'Laboratorium MPRA FKIP di lantai 2 untuk praktikum mikro dan pembelajaran.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 25,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FT',
                'type' => 'ruang-kelas',
                'code' => 'FT-E020406',
                'name' => 'Ruang Kuliah E.02.4.06',
                'description' => 'Ruang kuliah lantai 4 Gedung FT 2 sesuai denah resmi Untidar.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 40,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FT',
                'type' => 'ruang-kelas',
                'code' => 'FT-E020309',
                'name' => 'Ruang Kuliah E.02.3.09',
                'description' => 'Ruang kuliah lantai 3 Gedung FT 2 sesuai denah resmi Untidar.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 40,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-FT',
                'type' => 'laboratorium',
                'code' => 'FT-LAB1',
                'name' => 'Ruang Lab Komputer 1 FT 2 Lt. 2',
                'description' => 'Laboratorium komputer FT 2 lantai 2 untuk praktikum teknik dan pemrograman.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Computer->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 30,
                'rules' => ['buffer_minutes' => 20, 'min_notice_hours' => 4, 'weekly_quota' => 2],
                'hours' => $overnightHours,
            ],
            [
                'building' => 'TUG-FT',
                'type' => 'laboratorium',
                'code' => 'FT-LAB2',
                'name' => 'Ruang Lab Komputer 2 FT 2 Lt. 3',
                'description' => 'Laboratorium komputer FT 2 lantai 3 sesuai denah resmi Untidar.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Computer->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 30,
                'hours' => $overnightHours,
            ],
            [
                'building' => 'TUG-FT',
                'type' => 'laboratorium',
                'code' => 'FT-LAB-FT1',
                'name' => 'Laboratorium FT 1 Lt. 1',
                'description' => 'Ruang laboratorium dengan ruang alat dan laboran di lantai 1 Gedung FT 1.',
                'amenities' => [
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Accessible->value,
                ],
                'capacity' => 30,
                'hours' => $standardHours,
            ],
            [
                'building' => 'TUG-OLR',
                'type' => 'lapangan',
                'code' => 'OLR-01',
                'name' => 'Lapangan Olah Raga Kampus Tuguran',
                'description' => 'Lapangan olah raga terbuka di Kampus Tuguran untuk kegiatan mahasiswa.',
                'amenities' => [
                    FacilityAmenity::Accessible->value,
                ],
                'capacity' => 30,
                'rules' => ['requires_approval' => false],
                'hours' => $fieldHours,
            ],
            [
                'building' => 'SID-REK',
                'type' => 'aula',
                'code' => 'REK-SIDANG',
                'name' => 'Aula Sidang Gedung Rektorat',
                'description' => 'Aula sidang di Gedung Rektorat Pakuning Ilmu Tanah Jawi, Kampus Sidotopo.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Accessible->value,
                    FacilityAmenity::Stage->value,
                ],
                'capacity' => 120,
                'hours' => $standardHours,
            ],
            [
                'building' => 'SID-REK',
                'type' => 'ruang-seminar',
                'code' => 'REK-SENAT',
                'name' => 'Ruang Senat Gedung Rektorat',
                'description' => 'Ruang sidang senat di gedung rektorat delapan lantai Kampus Sidotopo.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Accessible->value,
                ],
                'capacity' => 60,
                'hours' => $standardHours,
            ],
            [
                'building' => 'SID-REK',
                'type' => 'ruang-seminar',
                'code' => 'REK-SEMINAR',
                'name' => 'Ruang Seminar Gedung Rektorat',
                'description' => 'Ruang seminar untuk kegiatan akademik dan institusional Untidar.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Accessible->value,
                ],
                'capacity' => 80,
                'hours' => $standardHours,
            ],
            [
                'building' => 'SID-REK',
                'type' => 'studio',
                'code' => 'REK-TV',
                'name' => 'Studio Untidar TV',
                'description' => 'Studio produksi siaran Untidar TV di Gedung Rektorat Kampus Sidotopo.',
                'amenities' => [
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Computer->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Stage->value,
                ],
                'capacity' => 20,
                'hours' => $overnightHours,
            ],
            [
                'building' => 'SID-FIS',
                'type' => 'laboratorium',
                'code' => 'FIS-TV',
                'name' => 'Laboratorium TV FISIPOL',
                'description' => 'Laboratorium televisi di Gedung Kuliah FISIPOL untuk praktikum komunikasi.',
                'amenities' => [
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Computer->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Stage->value,
                ],
                'capacity' => 25,
                'hours' => $standardHours,
            ],
            [
                'building' => 'SID-FIS',
                'type' => 'laboratorium',
                'code' => 'FIS-AUDIO',
                'name' => 'Laboratorium Audio FISIPOL',
                'description' => 'Laboratorium audio di Gedung Kuliah FISIPOL untuk praktikum penyiaran.',
                'amenities' => [
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::SoundSystem->value,
                    FacilityAmenity::Computer->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 25,
                'hours' => $standardHours,
            ],
            [
                'building' => 'SID-FIS',
                'type' => 'ruang-kelas',
                'code' => 'FIS-KULIAH',
                'name' => 'Ruang Kuliah Gedung FISIPOL Lt. 1',
                'description' => 'Ruang kuliah di Gedung Kuliah FISIPOL lima lantai Kampus Sidotopo.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                    FacilityAmenity::Accessible->value,
                ],
                'capacity' => 40,
                'hours' => $standardHours,
            ],
            [
                'building' => 'SID-FAP',
                'type' => 'laboratorium',
                'code' => 'FAP-TANAH',
                'name' => 'Laboratorium Tanah',
                'description' => 'Laboratorium tanah Fakultas Pertanian untuk praktikum ilmu tanah.',
                'amenities' => [
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 30,
                'hours' => $standardHours,
            ],
            [
                'building' => 'SID-FAP',
                'type' => 'laboratorium',
                'code' => 'FAP-GH',
                'name' => 'Green House Fakultas Pertanian',
                'description' => 'Rumah kaca Fakultas Pertanian untuk budidaya dan penelitian tanaman.',
                'amenities' => [
                    FacilityAmenity::Accessible->value,
                ],
                'capacity' => 25,
                'hours' => $fieldHours,
            ],
            [
                'building' => 'SID-LABT',
                'type' => 'laboratorium',
                'code' => 'LABT-COMP1',
                'name' => 'Ruang Lab Komputer 1 Gedung Lab Terpadu Lt. 4',
                'description' => 'Laboratorium komputer lantai 4 Gedung Laboratorium Terpadu Kampus Sidotopo.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Computer->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 30,
                'hours' => $standardHours,
            ],
            [
                'building' => 'SID-LABR',
                'type' => 'laboratorium',
                'code' => 'LABR-PRAKTIKUM',
                'name' => 'Ruang Praktikum Laboratorium Rekayasa Lt. 3',
                'description' => 'Ruang praktikum lantai 3 Gedung Laboratorium Rekayasa Kampus Sidotopo.',
                'amenities' => [
                    FacilityAmenity::Projector->value,
                    FacilityAmenity::AirConditioning->value,
                    FacilityAmenity::Whiteboard->value,
                    FacilityAmenity::Wifi->value,
                ],
                'capacity' => 30,
                'hours' => $standardHours,
            ],
        ];

        $facilityModels = DB::transaction(function () use (
            $buildings,
            $buildingRows,
            $types,
            $typeRows,
            $facilities,
            $now,
        ) {
            return Building::withoutEvents(function () use (
                $buildings,
                $buildingRows,
                $types,
                $typeRows,
                $facilities,
                $now,
            ) {
                return FacilityType::withoutEvents(function () use (
                    $buildings,
                    $buildingRows,
                    $types,
                    $typeRows,
                    $facilities,
                    $now,
                ) {
                    return Facility::withoutEvents(function () use (
                        $buildings,
                        $buildingRows,
                        $types,
                        $typeRows,
                        $facilities,
                        $now,
                    ) {
                        Building::upsert(
                            $buildingRows,
                            ['code'],
                            ['name', 'address', 'is_active', 'deleted_at', 'updated_at'],
                        );

                        $buildingIds = Building::query()
                            ->whereIn('code', array_keys($buildings))
                            ->pluck('id', 'code');

                        FacilityType::upsert(
                            $typeRows,
                            ['slug'],
                            [
                                'name',
                                'booking_strategy',
                                'default_buffer_minutes',
                                'default_min_duration_minutes',
                                'default_max_duration_minutes',
                                'default_min_notice_hours',
                                'default_max_advance_days',
                                'default_weekly_quota',
                                'requires_approval',
                                'is_active',
                                'updated_at',
                            ],
                        );

                        $typeIds = FacilityType::query()
                            ->whereIn('slug', array_keys($types))
                            ->pluck('id', 'slug');

                        $facilityRows = [];

                        foreach ($facilities as $data) {
                            $rules = $data['rules'] ?? [];
                            $facilityRows[] = [
                                'building_id' => (int) $buildingIds[$data['building']],
                                'facility_type_id' => (int) $typeIds[$data['type']],
                                'code' => $data['code'],
                                'name' => $data['name'],
                                'description' => $data['description'],
                                'amenities' => json_encode($data['amenities'], JSON_THROW_ON_ERROR),
                                'capacity' => $data['capacity'],
                                'buffer_minutes' => $this->ruleOverride($rules, 'buffer_minutes'),
                                'min_duration_minutes' => $this->ruleOverride($rules, 'min_duration_minutes'),
                                'max_duration_minutes' => $this->ruleOverride($rules, 'max_duration_minutes'),
                                'min_notice_hours' => $this->ruleOverride($rules, 'min_notice_hours'),
                                'max_advance_days' => $this->ruleOverride($rules, 'max_advance_days'),
                                'weekly_quota' => $this->ruleOverride($rules, 'weekly_quota'),
                                'requires_approval' => $this->ruleOverride($rules, 'requires_approval'),
                                'is_active' => true,
                                'deleted_at' => null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ];
                        }

                        Facility::upsert(
                            $facilityRows,
                            ['building_id', 'code'],
                            [
                                'facility_type_id',
                                'name',
                                'description',
                                'amenities',
                                'capacity',
                                'buffer_minutes',
                                'min_duration_minutes',
                                'max_duration_minutes',
                                'min_notice_hours',
                                'max_advance_days',
                                'weekly_quota',
                                'requires_approval',
                                'is_active',
                                'deleted_at',
                                'updated_at',
                            ],
                        );

                        $facilityModels = Facility::query()
                            ->whereIn('building_id', $buildingIds->values())
                            ->whereIn('code', array_column($facilities, 'code'))
                            ->get()
                            ->keyBy(static fn (Facility $facility): string => $facility->building_id.'|'.$facility->code);

                        $operatingHourRows = [];

                        foreach ($facilities as $data) {
                            $key = $buildingIds[$data['building']].'|'.$data['code'];
                            /** @var Facility $facility */
                            $facility = $facilityModels[$key];

                            foreach ($data['hours'] as $day => [$opensAt, $closesAt, $isClosed]) {
                                $operatingHourRows[] = [
                                    'facility_id' => $facility->id,
                                    'day_of_week' => $day,
                                    'opens_at' => $this->normalizeTimeString($isClosed ? '00:00' : (string) $opensAt),
                                    'closes_at' => $this->normalizeTimeString($isClosed ? '00:00' : (string) $closesAt),
                                    'is_closed' => $isClosed,
                                    'created_at' => $now,
                                    'updated_at' => $now,
                                ];
                            }
                        }

                        OperatingHour::upsert(
                            $operatingHourRows,
                            ['facility_id', 'day_of_week'],
                            ['opens_at', 'closes_at', 'is_closed', 'updated_at'],
                        );

                        return ['buildingIds' => $buildingIds, 'facilityModels' => $facilityModels];
                    });
                });
            });
        });

        $buildingIds = $facilityModels['buildingIds'];
        $keyedFacilities = $facilityModels['facilityModels'];

        foreach ($facilities as $data) {
            $key = $buildingIds[$data['building']].'|'.$data['code'];
            /** @var Facility $facility */
            $facility = $keyedFacilities[$key];

            if (isset($data['images'])) {
                $this->seedImages($facility, (int) $data['images']);
            }

            if ($data['blackout'] ?? false) {
                $this->seedBlackout($facility);
            }
        }

        $cache = app(CatalogCacheService::class);
        $cache->invalidateBuildings();
        $cache->invalidateFacilityTypes();
    }

    private function normalizeTimeString(string $time): string
    {
        return strlen($time) === 5 ? $time.':00' : $time;
    }

    private function seedImages(Facility $facility, int $count): void
    {
        $colors = [
            [29, 78, 216],
            [13, 148, 136],
            [180, 83, 9],
        ];

        for ($index = 0; $index < $count; $index++) {
            $path = "facilities/untidar/{$facility->code}-".($index + 1).'.png';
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
     * Placeholder sengaja dilewati pada disk S3 produksi agar seeding tidak
     * menunggu jaringan saat container booting.
     *
     * @return bool False bila disk tidak tersedia, agar seeding katalog tetap berjalan.
     */
    private function storePlaceholder(string $path, int $red, int $green, int $blue): bool
    {
        if (config('filesystems.disks.public.driver') === 's3') {
            return false;
        }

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

    /**
     * Ambil override aturan opsional dari definisi seeder fasilitas.
     *
     * @param  array<string, int|bool>  $rules
     */
    private function ruleOverride(array $rules, string $key): int|bool|null
    {
        return $rules[$key] ?? null;
    }
}
