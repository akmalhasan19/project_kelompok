# Gambar Bangunan & Prompt Ruangan Universitas Tidar

File ini mendampingi data baru di `database/seeders/FacilitySeeder.php`.

Data gedung dan kode ruangan diambil dari sumber resmi:

- Beranda Universitas Tidar, bagian Lokasi Kampus: https://untidar.ac.id/
- Halaman Fasilitas (daftar laboratorium dan fasilitas lain): https://untidar.ac.id/fasilitas/
- Berita peresmian Gedung Rektorat Sidotopo: https://untidar.ac.id/universitas-tidar-gelar-tasyakuran-penggunaan-gedung-rektorat-kampus-sidotopo/
- Poster denah ruangan SMUT/SMODS 2026 yang diunggah di pustaka media WordPress Untidar: https://untidar.ac.id/wp-json/wp/v2/media

Kapasitas, jam buka, dan aturan peminjaman di seeder adalah nilai awal. Sesuaikan melalui Super Admin Panel setelah data di-seed.

## A. URL gambar asli yang bisa dikunjungi dan diunduh

Semua URL di bawah berada di server resmi `untidar.ac.id` dan sudah diverifikasi bisa diunduh. Tag **FOTO** berarti foto/visual bangunan; tag **DENAH** berarti poster denah ruangan (cocok untuk referensi, bukan sebagai foto cover).

| Ruangan / kode seeder | Jenis | URL langsung |
| --- | --- | --- |
| AUD-SUWARSONO — Gedung Auditorium Dr. H. Suwarsono | FOTO (foto drone, gedung tampak depan) | https://untidar.ac.id/wp-content/uploads/2023/06/KAMPUS-DRONE.jpg |
| AUD-SUWARSONO — visual masterplan auditorium | FOTO (render arsitektur) | https://untidar.ac.id/wp-content/uploads/2016/01/Auditorium-scaled.jpg |
| SID-REK — Gedung Rektorat Pakuning Ilmu Tanah Jawi | FOTO (tampak depan, 8 lantai, fasad abu-kuning) | https://untidar.ac.id/wp-content/uploads/2026/01/DSC9155-scaled.jpg |
| SID-REK — area lapangan rektorat Sidotopo | FOTO | https://untidar.ac.id/wp-content/uploads/2026/01/Pelepasan-Tim-Mahasiswa-Berdampak-di-Lapangan-Rektorat-Sidotopo.jpg |
| FE-A2A1, FE-A4A3, FE-3A4, FE-RAPAT | DENAH (lengkap dengan kode ruangan) | https://untidar.ac.id/wp-content/uploads/2026/04/a.-Gedung-FE-1x2-m-2026_001.jpg-scaled.jpeg |
| FKIP-1201, FKIP-1205, FKIP-MPRA | DENAH | https://untidar.ac.id/wp-content/uploads/2026/06/B-DENAH-GEDUNG-FKIP-2X1-2026_001-scaled.jpg |
| FT-E020406, FT-E020309, FT-LAB1, FT-LAB2, FT-LAB-FT1 | DENAH Gedung FT 2 | https://untidar.ac.id/wp-content/uploads/2026/06/C-DENAH-GEDUNG-FT-1-2X3-2026_001-1.jpg |
| FT-E020406, FT-E020309, FT-LAB1, FT-LAB2 | DENAH alternatif Gedung FT 2 | https://untidar.ac.id/wp-content/uploads/2026/06/C-DENAH-GEDUNG-FT-1-2X3-2026_001-2-scaled.jpg |
| Gedung Kuliah Terpadu Sidotopo | DENAH | https://untidar.ac.id/wp-content/uploads/2026/06/F-DENAH-GEDUNG-KULIAH-TERPADU-SIDOTOPO-2X1-2026-fix_001-scaled.jpg |
| LABT-COMP1 — Gedung Laboratorium Terpadu | DENAH | https://untidar.ac.id/wp-content/uploads/2026/06/G-GEDUNG-LAB-TERPADU-SIDOTOPO-2X15-2026-fix_001-scaled.jpg |
| LABR-PRAKTIKUM — Gedung Laboratorium Rekayasa | DENAH | https://untidar.ac.id/wp-content/uploads/2026/06/J-GEDUNG-LAB-REKAYASA-SIDOTOPO-2X15-2026_001-scaled.jpg |
| Referensi suasana laboratorium Untidar | FOTO | https://untidar.ac.id/wp-content/uploads/2025/05/Kunjungan-ke-Laboratorium-BioTeC-Chemical-and-Biochemical-Process-Technology-and-Control-scaled.jpg |
| Referensi ruang rapat Fakultas Pertanian | FOTO | https://untidar.ac.id/wp-content/uploads/2023/05/faperta-1.jpeg |

Cara pakai: buka URL, simpan gambar, lalu unggah melalui Super Admin Panel pada menu fasilitas/ruangan terkait. Isi alt text dengan nama ruangan yang sesuai dengan kode seeder.

## B. Prompt untuk AI Image Generator

Gunakan prompt ini di ChatGPT Image, Nano Banana, atau generator sejenis. Rekomendasi: format 16:9, hasil photorealistic, dan hindari meminta teks pada gambar karena generator sering menghasilkan tulisan yang tidak terbaca. Setiap prompt di bawah sudah lengkap dan bisa langsung ditempel.

### Kampus Tuguran

**AUD-SUWARSONO — interior aula (pelengkap foto eksterior di atas)**
```
Photorealistic interior of a university auditorium in Indonesia, symmetric rows of upholstered seats facing a wide stage, warm wooden panel accents, subtle Javanese limasan-inspired ceiling motif, grey and golden-yellow color palette, bright daylight through tall side windows, clean and well maintained, wide-angle 16:9 architectural photograph, no people close-up, no signage text, no watermark.
```

**PERP-01 — Ruang Baca Perpustakaan Pusat**
```
Photorealistic interior of a modern Indonesian university library reading room, long communal study tables with laptops and books, floor-to-ceiling windows, green indoor plants, warm wood shelves, grey walls with subtle yellow accents, calm natural daylight, wide-angle 16:9 architectural photograph, no readable text, no watermark.
```

**FE-A2A1 — Ruang Kuliah A-2A.1**
```
Photorealistic university classroom interior in Indonesia, tiered seating for about 40 students, whiteboard and ceiling-mounted projector, air conditioning, light grey walls with mustard-yellow trim, fluorescent plus natural daylight, tidy and modern, wide-angle 16:9 architectural photograph, no people, no readable text, no watermark.
```

**FE-A4A3 — Ruang Kuliah A-4A.3**
```
Photorealistic university classroom interior on an upper floor in Indonesia, rows of desks for 40 students, large windows showing a tropical campus view, whiteboard, projector screen, grey and yellow color accents, bright morning light, wide-angle 16:9 architectural photograph, empty room, no signage text, no watermark.
```

**FE-3A4 — Ruang Lab Komputer FE 3A.4**
```
Photorealistic computer laboratory interior at an Indonesian university faculty of economics, 30 desktop computers on long desks, ergonomic chairs, projector screen at the front, cable management, light grey walls with yellow accents, cool LED lighting blended with daylight, wide-angle 16:9 architectural photograph, no people, no readable screen text, no watermark.
```

**FE-RAPAT — Ruang Rapat Fakultas Ekonomi**
```
Photorealistic faculty meeting room interior at an Indonesian university, oval conference table for 25 people, video conference screen on the wall, comfortable chairs, glass partition, warm wood and grey decor with subtle yellow accents, soft daylight, wide-angle 16:9 architectural photograph, empty room, no readable text, no watermark.
```

**FKIP-1201 — Ruang Kuliah 1.2.01**
```
Photorealistic teacher-training university classroom interior in Indonesia, 40 student desks, whiteboard, projector, wall posters with abstract educational graphics only, bright windows, grey and yellow color scheme, wide-angle 16:9 architectural photograph, empty classroom, no readable text, no watermark.
```

**FKIP-1205 — Ruang Kuliah 1.2.05**
```
Photorealistic university lecture classroom in Indonesia, semi-circular seating for 40 students, teaching podium, projector screen, light grey walls with warm yellow details, tropical daylight, clean modern finish, wide-angle 16:9 architectural photograph, no people, no readable text, no watermark.
```

**FKIP-MPRA — Ruang Lab MPRA FKIP Lt. 2**
```
Photorealistic micro teaching laboratory at an Indonesian university faculty of education, small classroom with cameras on tripods, observation room behind glass partition, student desks, whiteboard, grey and yellow accents, even indoor lighting, wide-angle 16:9 architectural photograph, no people, no readable text, no watermark.
```

**FT-E020406 — Ruang Kuliah E.02.4.06**
```
Photorealistic engineering faculty classroom interior in Indonesia on the fourth floor, 40 desks, drafting-style tables, whiteboard, projector, exposed concrete ceiling, grey walls with yellow vertical accents, daylight from large windows, wide-angle 16:9 architectural photograph, empty, no readable text, no watermark.
```

**FT-E020309 — Ruang Kuliah E.02.3.09**
```
Photorealistic engineering lecture room in Indonesia, rows of desks, whiteboard and projector, technical diagrams drawn as abstract line art only, grey and mustard-yellow palette, bright tropical daylight, tidy modern campus interior, wide-angle 16:9 architectural photograph, no people, no readable text, no watermark.
```

**FT-LAB1 — Ruang Lab Komputer 1 FT 2 Lt. 2**
```
Photorealistic computer lab for engineering students in Indonesia, 30 workstations with monitors and keyboards, network rack in the corner, projector, grey walls with yellow vertical fins matching a modern faculty building, cool LED lighting, wide-angle 16:9 architectural photograph, empty room, no readable text, no watermark.
```

**FT-LAB2 — Ruang Lab Komputer 2 FT 2 Lt. 3**
```
Photorealistic computer laboratory on the third floor of an Indonesian engineering faculty building, desktop PCs in two rows, ergonomic chairs, cable trays, large windows, grey and yellow interior accents, bright even lighting, wide-angle 16:9 architectural photograph, no people, no readable screen text, no watermark.
```

**FT-LAB-FT1 — Laboratorium FT 1 Lt. 1**
```
Photorealistic engineering laboratory interior on the ground floor of an Indonesian university, workbenches with tools and measuring instruments, separate small instrument storage room labeled conceptually with blank panels, concrete floor, grey walls with yellow trim, bright overhead lighting, wide-angle 16:9 architectural photograph, no people, no readable text, no watermark.
```

**OLR-01 — Lapangan Olah Raga Kampus Tuguran**
```
Photorealistic outdoor university sports field in Indonesia, green artificial turf, running track around the field, tropical trees and a grey-yellow faculty building in the background, late afternoon sunlight, students as small distant silhouettes only, wide-angle 16:9 landscape photograph, no readable signage, no watermark.
```

### Kampus Sidotopo — Gedung Rektorat Pakuning Ilmu Tanah Jawi

**REK-SIDANG — Aula Sidang Gedung Rektorat**
```
Photorealistic formal meeting hall inside a modern eight-storey Indonesian university rectorate, long conference table, rows of chairs, large projection screen, grey walls with vertical yellow fins visible through glass, warm recessed lighting, elegant institutional atmosphere, wide-angle 16:9 architectural photograph, empty room, no readable text, no watermark.
```

**REK-SENAT — Ruang Senat Gedung Rektorat**
```
Photorealistic senate chamber at an Indonesian public university, semicircular seating with upholstered chairs, central podium, wooden paneling combined with grey and yellow architectural fins, soft daylight from tall windows, formal and calm, wide-angle 16:9 architectural photograph, empty chamber, no readable text, no watermark.
```

**REK-SEMINAR — Ruang Seminar Gedung Rektorat**
```
Photorealistic seminar room inside a contemporary Indonesian university rectorate, theatre-style seating for 80 people, stage and projection screen, grey acoustic panels with mustard-yellow accents, bright even lighting, glass lobby outside the door, wide-angle 16:9 architectural photograph, no people, no readable text, no watermark.
```

**REK-TV — Studio Untidar TV**
```
Photorealistic small television studio at an Indonesian university, lighting rig, cameras on tripods, teleprompter, grey cyclorama backdrop with subtle yellow accent lighting, control desk with monitors, dark acoustic panels, wide-angle 16:9 architectural photograph, no people, no readable screen text, no watermark.
```

### Kampus Sidotopo — Fakultas dan Laboratorium

**FIS-TV — Laboratorium TV FISIPOL**
```
Photorealistic television production teaching lab at an Indonesian university faculty of social and political sciences, cameras, tripods, light stands, editing desks with monitors, grey walls and yellow accents, bright controlled studio lighting, wide-angle 16:9 architectural photograph, no people, no readable text, no watermark.
```

**FIS-AUDIO — Laboratorium Audio FISIPOL**
```
Photorealistic audio production laboratory at an Indonesian university, sound mixing console, studio monitors, padded acoustic wall panels, microphones on boom arms, grey and mustard-yellow color scheme, soft indoor lighting, wide-angle 16:9 architectural photograph, empty room, no readable text, no watermark.
```

**FIS-KULIAH — Ruang Kuliah Gedung FISIPOL Lt. 1**
```
Photorealistic classroom on the first floor of a five-storey social sciences lecture building in Indonesia, 40 desks, whiteboard, projector, grey walls with yellow details, large windows looking onto a green campus, bright daylight, wide-angle 16:9 architectural photograph, empty room, no readable text, no watermark.
```

**FAP-TANAH — Laboratorium Tanah**
```
Photorealistic soil science laboratory at an Indonesian university faculty of agriculture, lab benches with soil sample trays, microscopes, drying oven, sinks, white tiled walls, grey and yellow accents, bright natural daylight, wide-angle 16:9 architectural photograph, no people, no readable labels, no watermark.
```

**FAP-GH — Green House Fakultas Pertanian**
```
Photorealistic agricultural greenhouse at an Indonesian university campus, transparent glass and steel structure rows of potted plants and hydroponic channels, tropical sunlight, lush greenery, clean walkway, grey building edge with yellow trim visible outside, wide-angle 16:9 landscape photograph, no people, no readable text, no watermark.
```

**LABT-COMP1 — Ruang Lab Komputer 1 Gedung Lab Terpadu Lt. 4**
```
Photorealistic computer lab on the fourth floor of an integrated laboratory building at an Indonesian university, 30 desktop computers in neat rows, projector, glass wall overlooking a green campus, grey interiors with yellow vertical accents, cool bright lighting, wide-angle 16:9 architectural photograph, no people, no readable screen text, no watermark.
```

**LABR-PRAKTIKUM — Ruang Praktikum Laboratorium Rekayasa Lt. 3**
```
Photorealistic engineering practicum room on the third floor of a laboratory building in Indonesia, stainless steel workbenches, measuring instruments, tool cabinets, tall windows, concrete floor, grey walls with yellow highlights, bright overhead lighting, wide-angle 16:9 architectural photograph, no people, no readable text, no watermark.
```

## C. Catatan sebelum mengunggah

- Gunakan foto asli dari bagian A bila tersedia. Gambar hasil AI sebaiknya diberi keterangan di alt text bahwa ia adalah ilustrasi, bukan dokumentasi resmi.
- Foto drone Kampus Tuguran menampilkan gedung auditorium bernama Gedung Dr. H. Suwarsono; foto Gedung Rektorat menampilkan fasad abu-abu dengan sirip vertikal kuning yang khas.
- Poster denah bukan foto bangunan, tetapi sangat membantu memastikan letak dan kode ruangan saat mengisi data di Super Admin Panel.
