<?php

namespace Database\Seeders;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContentSampleSeeder extends Seeder
{
    /**
     * Mengisi masing-masing 6 data contoh (publish website saja,
     * tanpa membuat distribusi media sosial).
     */
    public function run(): void
    {
        $authorId = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->value('id') ?? User::query()->value('id');

        $this->seedNews($authorId);
        $this->seedPublications($authorId);
        $this->seedItProjects($authorId);
        $this->seedTechnologyProjects($authorId);
    }

    private function seedNews(?int $authorId): void
    {
        $items = [
            [
                'slug' => 'uji-lapangan-sensor-irigasi-presisi-subang',
                'title' => 'BATANI Gelar Uji Lapangan Sensor Irigasi Presisi di Lahan Padi Subang',
                'excerpt' => 'Tim riset BATANI menguji jaringan sensor kelembapan tanah berbasis LoRaWAN untuk mengoptimalkan jadwal pengairan sawah seluas 12 hektare.',
                'content' => '<p>Tim rekayasa BATANI Innovation Research melaksanakan uji lapangan perangkat sensor kelembapan tanah dan tinggi muka air di kawasan pertanian Subang, Jawa Barat. Sistem ini mengirimkan data telemetri setiap 15 menit menuju pusat pemantauan digital.</p><p>Hasil pemantauan awal menunjukkan penghematan penggunaan air irigasi hingga 28 persen dibandingkan metode penjadwalan konvensional, sekaligus menjaga kestabilan kelembapan pada fase vegetatif tanaman padi.</p>',
                'featured_image' => 'seed-samples/smart-farming.jpg',
                'published_at' => now()->subDays(2),
                'views_count' => 148,
            ],
            [
                'slug' => 'kolaborasi-riset-pemetaan-drone-multispektral',
                'title' => 'Kolaborasi Riset Pemetaan Kesehatan Tanaman Menggunakan Drone Multispektral',
                'excerpt' => 'Kemitraan lintas disiplin ini memfokuskan deteksi dini stres air dan serangan hama melalui analisis indeks vegetasi NDVI.',
                'content' => '<p>BATANI Innovation Research bersama mitra perguruan tinggi memulai program riset pemetaan citra multispektral pada lahan hortikultura dataran tinggi. Pemindaian berkala menghasilkan peta indeks kesehatan tanaman yang dapat diakses langsung oleh pengelola lahan.</p><p>Dengan deteksi dini pada area terdampak, tindakan perawatan dapat dilakukan secara terarah tanpa pemborosan input pertanian.</p>',
                'featured_image' => 'seed-samples/agri-drone.jpg',
                'published_at' => now()->subDays(5),
                'views_count' => 214,
            ],
            [
                'slug' => 'workshop-analitik-data-pertanian-berkelanjutan',
                'title' => 'Workshop Analitik Data Iklim Mikro untuk Pengelola Kawasan Agroindustri',
                'excerpt' => 'Pelatihan teknis pembacaan data stasiun cuaca otomatis dan penyusunan strategi tanam adaptif menghadapi perubahan musim.',
                'content' => '<p>Sebanyak 45 peserta dari kelompok tani modern dan pengelola kawasan agroindustri mengikuti workshop analitik data iklim mikro yang diselenggarakan oleh tim riset BATANI. Materi mencakup kalibrasi sensor cuaca, interpretasi anomali curah hujan, hingga penyusunan kalender tanam berbasis data historis.</p>',
                'featured_image' => 'seed-samples/research-lab.jpg',
                'published_at' => now()->subDays(9),
                'views_count' => 176,
            ],
            [
                'slug' => 'peluncuran-dashboard-monitoring-rantai-pasok-pangan',
                'title' => 'Peluncuran Dashboard Pemantauan Rantai Pasok dan Stok Komoditas Daerah',
                'excerpt' => 'Platform digital terbaru membantu pemetaan volume panen, kapasitas gudang, dan distribusi antarwilayah secara transparan.',
                'content' => '<p>Divisi sistem informasi BATANI merilis versi perdana dashboard pemantauan rantai pasok komoditas pangan. Platform ini mengintegrasikan pencatatan hasil panen dari tingkat koperasi hingga distribusi pasar induk dalam satu tampilan analitik terpadu.</p>',
                'featured_image' => 'seed-samples/smart-farming.jpg',
                'published_at' => now()->subDays(14),
                'views_count' => 193,
            ],
            [
                'slug' => 'kunjungan-studi-laboratorium-bioteknologi-batani',
                'title' => 'Kunjungan Studi Peneliti Muda ke Laboratorium Analisis Tanah dan Bioteknologi',
                'excerpt' => 'Agenda pertukaran wawasan mengenai metode pengujian unsur hara cepat serta digitalisasi arsip hasil laboratorium.',
                'content' => '<p>Laboratorium BATANI Innovation Research menerima kunjungan delegasi peneliti muda untuk meninjau alur pengujian sampel tanah, pemodelan kesuburan lahan, serta integrasi data laboratorium dengan sistem rekomendasi pemupukan berimbang.</p>',
                'featured_image' => 'seed-samples/research-lab.jpg',
                'published_at' => now()->subDays(20),
                'views_count' => 132,
            ],
            [
                'slug' => 'implementasi-panel-surya-stasiun-telemetri-mandiri',
                'title' => 'Implementasi Sistem Daya Surya Mandiri pada Stasiun Telemetri Lahan Terpencil',
                'excerpt' => 'Integrasi panel surya berdaya rendah memastikan operasional perangkat pemantauan tetap berjalan stabil tanpa jaringan listrik utama.',
                'content' => '<p>Untuk menjawab tantangan ketersediaan listrik di area pertanian terpencil, tim perangkat keras BATANI menerapkan modul manajemen daya surya dengan baterai LiFePO4. Sistem ini mampu beroperasi penuh selama tujuh hari berturut-turut meski dalam kondisi mendung.</p>',
                'featured_image' => 'seed-samples/agri-drone.jpg',
                'published_at' => now()->subDays(27),
                'views_count' => 165,
            ],
        ];

        foreach ($items as $item) {
            News::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $authorId,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => $item['content'],
                    'featured_image' => $item['featured_image'],
                    'status' => 'published',
                    'published_at' => $item['published_at'],
                    'seo_title' => $item['title'],
                    'seo_description' => $item['excerpt'],
                    'views_count' => $item['views_count'],
                ]
            );
        }
    }

    private function seedPublications(?int $authorId): void
    {
        $items = [
            [
                'slug' => 'efisiensi-irigasi-otomatis-berbasis-sensor-kelembapan-tanah',
                'title' => 'Evaluasi Efisiensi Irigasi Otomatis Berbasis Jaringan Sensor Kelembapan Tanah di Lahan Sawah Tropis',
                'abstract' => 'Kajian empiris mengenai dampak otomasi katup irigasi berbasis ambang batas kelembapan tanah terhadap efisiensi konsumsi air dan stabilitas hasil panen padi pada dua musim tanam.',
                'content' => '<p>Penelitian ini mengevaluasi kinerja sistem irigasi tertutup berbasis sensor kapasitif yang terhubung melalui protokol LoRaWAN. Pengujian dilakukan pada petak uji dan petak kontrol dengan karakteristik tanah aluvial.</p><p>Temuan utama menunjukkan pengurangan volume air hingga 26,4 persen tanpa penurunan bobot gabah kering panen.</p>',
                'authors' => 'Dr. Raka Pratama, Ir. Nadia Kusuma',
                'publisher' => 'BATANI Research Series',
                'publication_date' => now()->subDays(10)->toDateString(),
                'cover_image' => 'seed-samples/smart-farming.jpg',
                'published_at' => now()->subDays(4),
                'views_count' => 245,
                'downloads_count' => 84,
            ],
            [
                'slug' => 'deteksi-dini-serangan-hama-padi-citra-multispektral',
                'title' => 'Deteksi Dini Stres Biotik Tanaman Padi Menggunakan Citra Drone Multispektral dan Pembelajaran Mesin',
                'abstract' => 'Analisis klasifikasi spektral NDVI dan NDRE untuk mengidentifikasi zona serangan hama lebih awal sebelum gejala visual terlihat jelas di permukaan lahan.',
                'content' => '<p>Pemantauan manual pada lahan luas kerap mengalami keterlambatan identifikasi gejala hama. Makalah ini memaparkan alur pengolahan citra udara resolusi tinggi serta akurasi model klasifikasi pada berbagai kondisi pencahayaan.</p>',
                'authors' => 'Ir. Nadia Kusuma, Dimas Mahendra, M.Kom.',
                'publisher' => 'Jurnal Inovasi Agroteknologi Nusantara',
                'publication_date' => now()->subDays(25)->toDateString(),
                'cover_image' => 'seed-samples/agri-drone.jpg',
                'published_at' => now()->subDays(8),
                'views_count' => 310,
                'downloads_count' => 119,
            ],
            [
                'slug' => 'pemodelan-prediksi-produktivitas-hortikultura-data-iklim-mikro',
                'title' => 'Pemodelan Prediksi Produktivitas Hortikultura Berdasarkan Deret Waktu Data Iklim Mikro',
                'abstract' => 'Pendekatan statistik dan regresi berbasis data suhu, kelembapan relatif, serta radiasi matahari untuk memperkirakan jendela panen optimal komoditas hortikultura.',
                'content' => '<p>Fluktuasi cuaca lokal berdampak langsung pada siklus pertumbuhan tanaman hortikultura. Studi ini membangun model estimasi berbasis catatan sensor harian selama 18 bulan di tiga sentra produksi.</p>',
                'authors' => 'Dr. Hendra Wijaya, Sinta Rahmawati, M.Si.',
                'publisher' => 'BATANI Research Series',
                'publication_date' => now()->subDays(42)->toDateString(),
                'cover_image' => 'seed-samples/research-lab.jpg',
                'published_at' => now()->subDays(13),
                'views_count' => 189,
                'downloads_count' => 63,
            ],
            [
                'slug' => 'arsitektur-telemetri-lorawan-berdaya-rendah-kawasan-pertanian',
                'title' => 'Perancangan Arsitektur Telemetri LoRaWAN Berdaya Rendah untuk Kawasan Pertanian Tanpa Jaringan Seluler',
                'abstract' => 'Rancangan topologi gateway, penjadwalan duty-cycle, dan manajemen baterai surya agar transmisi data lapangan tetap stabil pada radius hingga 6 kilometer.',
                'content' => '<p>Keterbatasan cakupan seluler di pedesaan menuntut arsitektur komunikasi mandiri. Publikasi ini mendokumentasikan pengujian redaman sinyal di area berkontur serta profil konsumsi arus setiap node sensor.</p>',
                'authors' => 'Budi Santoso, M.T., Arif Nugroho, S.T.',
                'publisher' => 'Prosiding Rekayasa Sistem Terapan',
                'publication_date' => now()->subDays(60)->toDateString(),
                'cover_image' => 'seed-samples/agri-drone.jpg',
                'published_at' => now()->subDays(19),
                'views_count' => 274,
                'downloads_count' => 97,
            ],
            [
                'slug' => 'kajian-pemupukan-berimbang-berbasis-peta-hara-digital',
                'title' => 'Kajian Penerapan Pemupukan Berimbang Berbasis Peta Unsur Hara Digital pada Lahan Kering',
                'abstract' => 'Studi komparatif dosis pemupukan adaptif berbasis hasil uji laboratorium tanah cepat terhadap biaya produksi dan kualitas hasil panen jagung.',
                'content' => '<p>Pemberian pupuk seragam sering menimbulkan kelebihan unsur di satu zona dan defisiensi di zona lain. Laporan ini menyajikan metode interpolasi spasial untuk menghasilkan rekomendasi dosis per blok lahan.</p>',
                'authors' => 'Sinta Rahmawati, M.Si., Dr. Raka Pratama',
                'publisher' => 'BATANI Research Series',
                'publication_date' => now()->subDays(85)->toDateString(),
                'cover_image' => 'seed-samples/research-lab.jpg',
                'published_at' => now()->subDays(24),
                'views_count' => 162,
                'downloads_count' => 58,
            ],
            [
                'slug' => 'digitalisasi-ketertelusuran-rantai-pasok-pangan-regional',
                'title' => 'Kerangka Kerja Digitalisasi Ketertelusuran Rantai Pasok Komoditas Pangan Tingkat Regional',
                'abstract' => 'Rekomendasi standar pencatatan batch panen, mutu pascapanen, dan pertukaran data antar koperasi tani serta distributor pangan daerah.',
                'content' => '<p>Transparansi rantai pasok memperkuat posisi tawar petani sekaligus memudahkan pengendalian mutu. Dokumen ini menguraikan skema data minimal dan tata kelola sistem ketertelusuran yang realistis diterapkan di daerah.</p>',
                'authors' => 'Dimas Mahendra, M.Kom., Dr. Hendra Wijaya',
                'publisher' => 'BATANI Policy Brief',
                'publication_date' => now()->subDays(110)->toDateString(),
                'cover_image' => 'seed-samples/smart-farming.jpg',
                'published_at' => now()->subDays(30),
                'views_count' => 205,
                'downloads_count' => 76,
            ],
        ];

        foreach ($items as $item) {
            Publication::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $authorId,
                    'title' => $item['title'],
                    'abstract' => $item['abstract'],
                    'content' => $item['content'],
                    'authors' => $item['authors'],
                    'publisher' => $item['publisher'],
                    'publication_date' => $item['publication_date'],
                    'cover_image' => $item['cover_image'],
                    'document_path' => null,
                    'status' => 'published',
                    'published_at' => $item['published_at'],
                    'seo_title' => $item['title'],
                    'seo_description' => $item['abstract'],
                    'views_count' => $item['views_count'],
                    'downloads_count' => $item['downloads_count'],
                ]
            );
        }
    }

    private function seedItProjects(?int $authorId): void
    {
        $items = [
            [
                'slug' => 'platform-monitoring-telemetri-lahan-batani-cloud',
                'title' => 'Platform Monitoring Telemetri Lahan (BATANI Telemetry Hub)',
                'excerpt' => 'Aplikasi web real-time untuk memantau kelembapan tanah, suhu udara, curah hujan, serta status baterai puluhan titik sensor lapangan.',
                'description' => '<p>BATANI Telemetry Hub dirancang sebagai pusat kendali data dari seluruh perangkat IoT pertanian yang terpasang di berbagai lokasi uji. Sistem menyediakan grafik deret waktu, notifikasi ambang batas otomatis, serta ekspor data penelitian.</p>',
                'client' => 'Internal Riset & Mitra Kawasan Tani',
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'technologies' => ['Laravel', 'Vue 3', 'Inertia', 'MySQL', 'MQTT'],
                'started_at' => now()->subMonths(8)->toDateString(),
                'completed_at' => now()->subMonths(2)->toDateString(),
                'published_at' => now()->subDays(3),
            ],
            [
                'slug' => 'sistem-informasi-manajemen-laboratorium-tanah',
                'title' => 'Sistem Informasi Manajemen Laboratorium Analisis Tanah',
                'excerpt' => 'Digitalisasi alur penerimaan sampel, pencatatan hasil uji NPK/pH, verifikasi analis, hingga penerbitan laporan rekomendasi pemupukan.',
                'description' => '<p>Sistem ini memangkas waktu penyusunan laporan uji tanah dengan mengotomatiskan validasi parameter kimia tanah dan menghasilkan dokumen rekomendasi dosis pupuk yang terstandarisasi bagi petani maupun mitra korporasi.</p>',
                'client' => 'Laboratorium Agroteknologi Daerah',
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'technologies' => ['Laravel', 'Filament', 'PostgreSQL', 'Tailwind CSS'],
                'started_at' => now()->subMonths(10)->toDateString(),
                'completed_at' => now()->subMonths(4)->toDateString(),
                'published_at' => now()->subDays(7),
            ],
            [
                'slug' => 'portal-ketertelusuran-panen-dan-distribusi-koperasi',
                'title' => 'Portal Ketertelusuran Panen & Distribusi Koperasi Pangan',
                'excerpt' => 'Sistem pencatatan batch hasil panen berbasis kode QR untuk memantau mutu, volume gudang, dan alur pengiriman komoditas.',
                'description' => '<p>Dirancang agar mudah digunakan oleh operator koperasi di lapangan, portal ini merekam tanggal panen, lokasi blok tanam, hasil sortir mutu, serta riwayat pengiriman hingga diterima pembeli.</p>',
                'client' => 'Gabungan Koperasi Agribisnis Jawa Barat',
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'technologies' => ['Laravel', 'Vue 3', 'REST API', 'QR Code'],
                'started_at' => now()->subMonths(12)->toDateString(),
                'completed_at' => now()->subMonths(5)->toDateString(),
                'published_at' => now()->subDays(12),
            ],
            [
                'slug' => 'webgis-pemetaan-kesesuaian-lahan-pertanian',
                'title' => 'WebGIS Pemetaan Kesesuaian Lahan & Indeks Vegetasi',
                'excerpt' => 'Peta interaktif berlapis yang menampilkan batas petak lahan, indeks kesehatan tanaman hasil drone, serta riwayat produktivitas.',
                'description' => '<p>Platform WebGIS ini memudahkan peneliti dan perencana wilayah membandingkan kondisi vegetasi antar musim tanam secara visual serta mengidentifikasi area lahan yang membutuhkan intervensi teknis.</p>',
                'client' => 'Dinas Ketahanan Pangan Mitra',
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'technologies' => ['Vue 3', 'Leaflet', 'GeoJSON', 'Laravel'],
                'started_at' => now()->subMonths(9)->toDateString(),
                'completed_at' => now()->subMonths(3)->toDateString(),
                'published_at' => now()->subDays(17),
            ],
            [
                'slug' => 'repositori-publikasi-dan-arsip-riset-digital',
                'title' => 'Repositori Publikasi & Arsip Data Riset Terbuka',
                'excerpt' => 'Portal katalogisasi dokumen ilmiah, pencarian lintas metadata penulis dan abstrak, serta pencatatan statistik unduhan dokumen PDF.',
                'description' => '<p>Repositori ini mengelola penyimpanan dokumen riset secara terstruktur dan aman, dilengkapi kontrol akses dokumen serta integrasi pencarian global untuk mempercepat diseminasi hasil kajian.</p>',
                'client' => 'Konsorsium Peneliti Agroteknologi',
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'technologies' => ['Laravel', 'Filament', 'Inertia', 'Tailwind CSS'],
                'started_at' => now()->subMonths(6)->toDateString(),
                'completed_at' => now()->subMonth()->toDateString(),
                'published_at' => now()->subDays(22),
            ],
            [
                'slug' => 'aplikasi-kalibrasi-dan-pencatatan-uji-lapangan',
                'title' => 'Aplikasi Pencatatan Uji Lapangan & Kalibrasi Sensor',
                'excerpt' => 'Aplikasi web responsif bagi teknisi lapangan untuk mencatat jadwal kalibrasi perangkat, foto dokumentasi, dan log pemeliharaan.',
                'description' => '<p>Memastikan seluruh sensor yang terpasang tetap akurat dengan pencatatan riwayat kalibrasi berkala, status pemeliharaan berkala, serta pelacakan komponen pengganti per lokasi instalasi.</p>',
                'client' => 'Divisi Operasi Lapangan BATANI',
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'technologies' => ['Laravel', 'Vue 3', 'PWA', 'MySQL'],
                'started_at' => now()->subMonths(7)->toDateString(),
                'completed_at' => now()->subMonths(2)->toDateString(),
                'published_at' => now()->subDays(28),
            ],
        ];

        foreach ($items as $item) {
            ItProject::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $authorId,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'description' => $item['description'],
                    'client' => $item['client'],
                    'thumbnail' => $item['thumbnail'],
                    'gallery' => null,
                    'technologies' => $item['technologies'],
                    'project_url' => null,
                    'demo_url' => null,
                    'started_at' => $item['started_at'],
                    'completed_at' => $item['completed_at'],
                    'status' => 'published',
                    'published_at' => $item['published_at'],
                    'seo_title' => $item['title'],
                    'seo_description' => $item['excerpt'],
                ]
            );
        }
    }

    private function seedTechnologyProjects(?int $authorId): void
    {
        $items = [
            [
                'slug' => 'sistem-irigasi-presisi-iot-lorawan',
                'title' => 'Sistem Irigasi Presisi Otomatis Berbasis IoT & LoRaWAN',
                'excerpt' => 'Pengendali katup irigasi otomatis berbasis sensor kelembapan tanah multi-kedalaman dengan komunikasi jarak jauh hemat daya.',
                'description' => '<p>Perangkat ini memadukan probe sensor kelembapan tanah pada kedalaman 15 cm dan 30 cm dengan unit aktuator katup bertenaga surya. Ketika kelembapan turun di bawah ambang batas fase tumbuh, sistem membuka saluran air secara otomatis.</p>',
                'specifications' => '<ul><li>Mikrokontroler: ESP32-S3 + Transceiver LoRa SX1262 (920–923 MHz)</li><li>Catu Daya: Panel Surya 20W + Baterai LiFePO4 12V 12Ah</li><li>Proteksi Enclosure: IP66 tahan hujan dan debu</li></ul>',
                'client' => 'Kawasan Pertanian Percontohan Subang',
                'location' => 'Subang, Jawa Barat',
                'technologies' => ['ESP32', 'LoRaWAN', 'Soil Sensor', 'Solar Power'],
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'development_status' => 'implementation',
                'started_at' => now()->subMonths(11)->toDateString(),
                'completed_at' => now()->subMonths(2)->toDateString(),
                'published_at' => now()->subDays(2),
            ],
            [
                'slug' => 'drone-pemetaan-multispektral-deteksi-hama',
                'title' => 'Wahana Drone Multispektral untuk Pemetaan Kesehatan Tanaman',
                'excerpt' => 'Integrasi kamera multispektral dan jalur terbang otonom guna menghasilkan peta indeks vegetasi NDVI secara cepat.',
                'description' => '<p>Sistem pemindaian udara ini mampu memetakan hingga 25 hektare lahan dalam satu sesi penerbangan. Data citra diolah untuk mendeteksi zona kekurangan nitrogen maupun potensi serangan hama secara dini.</p>',
                'specifications' => '<ul><li>Durasi Terbang: 32 menit per siklus baterai</li><li>Kamera: Sensor 5-band (RGB, RedEdge, NIR)</li><li>Akurasi Geotagging: RTK GNSS sentimeter</li></ul>',
                'client' => 'Program Riset Ketahanan Pangan',
                'location' => 'Garut, Jawa Barat',
                'technologies' => ['UAV Autonomy', 'Multispectral', 'Computer Vision', 'RTK GNSS'],
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'development_status' => 'testing',
                'started_at' => now()->subMonths(9)->toDateString(),
                'completed_at' => null,
                'published_at' => now()->subDays(6),
            ],
            [
                'slug' => 'stasiun-cuaca-mikro-mandiri-tenaga-surya',
                'title' => 'Stasiun Cuaca Mikro Mandiri Berbasis Tenaga Surya',
                'excerpt' => 'Unit pemantau suhu, kelembapan udara, kecepatan angin, radiasi surya, dan curah hujan yang mengirim data berkala ke server.',
                'description' => '<p>Dirancang untuk beroperasi terus-menerus di area terbuka, stasiun cuaca mikro ini membantu petani dan peneliti memantau dinamika iklim lokal serta mengantisipasi potensi penyakit tanaman akibat kelembapan berlebih.</p>',
                'specifications' => '<ul><li>Parameter: Suhu, RH, Curah Hujan Tipping Bucket, Anemometer, Lux/Pyranometer</li><li>Interval Kirim: 10 menit via GSM/LoRa</li><li>Ketahanan Cadangan Daya: Hingga 7 hari tanpa matahari</li></ul>',
                'client' => 'Sentra Hortikultura Lembang',
                'location' => 'Bandung Barat, Jawa Barat',
                'technologies' => ['Weather Telemetry', 'RS485 Modbus', 'LoRa', 'LiFePO4'],
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'development_status' => 'completed',
                'started_at' => now()->subMonths(14)->toDateString(),
                'completed_at' => now()->subMonths(5)->toDateString(),
                'published_at' => now()->subDays(11),
            ],
            [
                'slug' => 'modul-fertigasi-cerdas-rumah-kaca-hidroponik',
                'title' => 'Modul Fertigasi Cerdas untuk Rumah Kaca Hidroponik',
                'excerpt' => 'Pengendali dosis nutrisi AB-Mix dan pH air otomatis berbasis sensor EC/pH real-time untuk budidaya intensif dalam greenhouse.',
                'description' => '<p>Modul fertigasi ini menjaga konsentrasi nutrisi (EC) dan tingkat keasaman (pH) larutan secara stabil sepanjang siklus pertumbuhan, dilengkapi pompa peristaltik presisi dan pemantauan jarak jauh.</p>',
                'specifications' => '<ul><li>Sensor: Industrial EC Probe & pH Probe dengan kompensasi suhu</li><li>Aktuator: 4 kanal pompa dosing peristaltik</li><li>Antarmuka: Layar sentuh lokal + Web Dashboard</li></ul>',
                'client' => 'Mitra Greenhouse Melon Premium',
                'location' => 'Bogor, Jawa Barat',
                'technologies' => ['PLC/MCU', 'EC/pH Sensor', 'Peristaltic Dosing', 'MQTT'],
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'development_status' => 'prototype',
                'started_at' => now()->subMonths(6)->toDateString(),
                'completed_at' => null,
                'published_at' => now()->subDays(16),
            ],
            [
                'slug' => 'perangkat-uji-cepat-unsur-hara-tanah-portabel',
                'title' => 'Perangkat Uji Cepat Unsur Hara Tanah Portabel (NPK & pH)',
                'excerpt' => 'Alat ukur lapangan portabel untuk membaca estimasi nitrogen, fosfor, kalium, dan pH tanah secara cepat dengan sinkronisasi data digital.',
                'description' => '<p>Mempermudah penyuluh dan peneliti memperoleh gambaran cepat kondisi hara di puluhan titik sampel sebelum dilakukan analisis lanjutan di laboratorium.</p>',
                'specifications' => '<ul><li>Pembacaan: N, P, K, pH, EC, dan Suhu Tanah</li><li>Konektivitas: Bluetooth BLE ke aplikasi pencatatan</li><li>Baterai: Isi ulang USB-C tahan 12 jam pemakaian</li></ul>',
                'client' => 'Tim Riset Kesuburan Tanah BATANI',
                'location' => 'Karawang, Jawa Barat',
                'technologies' => ['Embedded System', 'NPK Probe', 'Bluetooth BLE', 'Calibration'],
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'development_status' => 'research',
                'started_at' => now()->subMonths(5)->toDateString(),
                'completed_at' => null,
                'published_at' => now()->subDays(21),
            ],
            [
                'slug' => 'microgrid-surya-pengering-pascapanen-terkendali',
                'title' => 'Sistem Pengering Pascapanen Terkendali Berbasis Microgrid Surya',
                'excerpt' => 'Ruang pengering hasil panen dengan kontrol suhu dan sirkulasi udara otomatis untuk menjaga mutu kadar air gabah dan kopi.',
                'description' => '<p>Mengurangi ketergantungan pada penjemuran terbuka yang rentan cuaca, sistem pengering hibrida ini mengatur kecepatan blower dan profil suhu berdasarkan pembacaan sensor kadar air ruang pengering.</p>',
                'specifications' => '<ul><li>Sumber Energi: Panel Surya 3 kWp + Inverter Hibrida</li><li>Kontrol: PID Suhu & Kelembapan Ruang Pengering</li><li>Kapasitas Uji: 500 kg per batch pengeringan</li></ul>',
                'client' => 'Koperasi Pengolahan Pascapanen',
                'location' => 'Sumedang, Jawa Barat',
                'technologies' => ['Solar Microgrid', 'PID Control', 'Thermal Sensor', 'IoT'],
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'development_status' => 'implementation',
                'started_at' => now()->subMonths(12)->toDateString(),
                'completed_at' => now()->subMonths(3)->toDateString(),
                'published_at' => now()->subDays(26),
            ],
        ];

        foreach ($items as $item) {
            ProjectTechnology::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $authorId,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'description' => $item['description'],
                    'client' => $item['client'],
                    'location' => $item['location'],
                    'specifications' => $item['specifications'],
                    'technologies' => $item['technologies'],
                    'thumbnail' => $item['thumbnail'],
                    'gallery' => null,
                    'video_url' => null,
                    'project_url' => null,
                    'started_at' => $item['started_at'],
                    'completed_at' => $item['completed_at'],
                    'development_status' => $item['development_status'],
                    'status' => 'published',
                    'published_at' => $item['published_at'],
                    'seo_title' => $item['title'],
                    'seo_description' => $item['excerpt'],
                ]
            );
        }
    }
}
