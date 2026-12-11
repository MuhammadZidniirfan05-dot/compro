<?php

namespace Database\Seeders;

use App\Models\ItProject;
use App\Models\News;
use App\Models\User;
use Illuminate\Database\Seeder;

class PaginationSampleSeeder extends Seeder
{
    /**
     * Menambahkan data contoh tambahan untuk Project IT & Berita
     * agar masing-masing memiliki minimal 3 halaman (9 item per halaman).
     */
    public function run(): void
    {
        $authorId = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->value('id') ?? User::query()->value('id');

        $this->seedAdditionalItProjects($authorId);
        $this->seedAdditionalNews($authorId);
    }

    private function seedAdditionalItProjects(?int $authorId): void
    {
        $projects = [
            [
                'slug' => 'sistem-audit-keamanan-jaringan-instansi',
                'title' => 'Sistem Audit & Pemantauan Keamanan Jaringan Instansi',
                'excerpt' => 'Platform pemindaian kerentanan berkala dan pencatatan log aktivitas keamanan untuk infrastruktur server internal.',
                'client' => 'Mitra Infrastruktur Digital Daerah',
                'technologies' => ['Laravel', 'Vue 3', 'Docker', 'PostgreSQL'],
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 32,
            ],
            [
                'slug' => 'aplikasi-manajemen-aset-perangkat-keras-iot',
                'title' => 'Aplikasi Manajemen Aset & Inventaris Perangkat Keras IoT',
                'excerpt' => 'Sistem pelacakan siklus hidup sensor, baterai, gateway, dan jadwal penggantian komponen di lapangan.',
                'client' => 'Divisi Rekayasa BATANI',
                'technologies' => ['Laravel', 'Filament', 'Tailwind CSS', 'MySQL'],
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'days_ago' => 36,
            ],
            [
                'slug' => 'portal-layanan-data-iklim-terbuka-regional',
                'title' => 'Portal Layanan Data Iklim & Curah Hujan Terbuka',
                'excerpt' => 'API publik dan dashboard visualisasi seri waktu curah hujan, suhu, dan kelembapan udara lintas kecamatan.',
                'client' => 'Konsorsium Riset Agroklimat',
                'technologies' => ['Laravel', 'REST API', 'Vue 3', 'Chart.js'],
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 41,
            ],
            [
                'slug' => 'sistem-penjadwalan-pelatihan-dan-sertifikasi-sdm',
                'title' => 'Sistem Penjadwalan Pelatihan & Sertifikasi Kompetensi SDM',
                'excerpt' => 'Platform pendaftaran peserta, evaluasi pasca-pelatihan, dan penerbitan sertifikat digital terverifikasi QR.',
                'client' => 'Pusat Pengembangan SDM Mitra',
                'technologies' => ['Laravel', 'Inertia', 'Vue 3', 'MySQL'],
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'days_ago' => 46,
            ],
            [
                'slug' => 'dashboard-analitik-kunjungan-dan-okupansi-kawasan',
                'title' => 'Dashboard Analitik Kunjungan & Daya Dukung Kawasan Wisata',
                'excerpt' => 'Sistem pemantauan arus pengunjung harian untuk mendukung pengelolaan destinasi wisata berkelanjutan.',
                'client' => 'Pengelola Kawasan Wisata Daerah',
                'technologies' => ['Laravel', 'Vue 3', 'Tailwind CSS', 'Redis'],
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 50,
            ],
            [
                'slug' => 'sistem-informasi-pengelolaan-risiko-bencana-komunitas',
                'title' => 'Sistem Informasi Pengelolaan Risiko Bencana Berbasis Komunitas',
                'excerpt' => 'Aplikasi pelaporan kejadian cepat, pemetaan titik rawan, dan koordinasi relawan tingkat desa.',
                'client' => 'Forum Pengurangan Risiko Bencana',
                'technologies' => ['Laravel', 'Leaflet', 'Vue 3', 'PostgreSQL'],
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 55,
            ],
            [
                'slug' => 'integrasi-erp-koperasi-tani-dan-pencatatan-keuangan',
                'title' => 'Integrasi ERP Ringan untuk Koperasi Produsen & Keuangan Mikro',
                'excerpt' => 'Modul pembukuan transaksi anggota, stok sarana produksi, dan laporan arus kas otomatis.',
                'client' => 'Koperasi Agribisnis Mandiri',
                'technologies' => ['Laravel', 'Filament', 'MySQL', 'Alpine.js'],
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'days_ago' => 60,
            ],
            [
                'slug' => 'platform-survei-sosio-ekonomi-lapangan-offline-first',
                'title' => 'Platform Survei Sosio-Ekonomi Lapangan (Offline-First)',
                'excerpt' => 'Aplikasi pengumpulan data responden di area minim sinyal dengan sinkronisasi otomatis ke server pusat.',
                'client' => 'Tim Riset Sosial BATANI',
                'technologies' => ['Vue 3', 'PWA', 'IndexedDB', 'Laravel'],
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 65,
            ],
            [
                'slug' => 'portal-katalog-standar-teknis-dan-dokumen-sni',
                'title' => 'Portal Katalogisasi Standar Teknis & Dokumen Kepatuhan Mutu',
                'excerpt' => 'Repositori terstruktur untuk pencarian klausul standar pengujian produk dan daftar periksa audit mutu.',
                'client' => 'Lembaga Kajian Standardisasi Industri',
                'technologies' => ['Laravel', 'Meilisearch', 'Vue 3', 'Tailwind CSS'],
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'days_ago' => 70,
            ],
            [
                'slug' => 'sistem-monitoring-energi-surya-komunitas-residensial',
                'title' => 'Sistem Monitoring Penyimpanan Energi Surya Komunitas',
                'excerpt' => 'Dashboard pemantauan kapasitas baterai komunal, beban listrik harian, dan efisiensi distribusi energi terbarukan.',
                'client' => 'Inisiatif Energi Terbarukan Lokal',
                'technologies' => ['Laravel', 'MQTT', 'Vue 3', 'TimescaleDB'],
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 75,
            ],
            [
                'slug' => 'aplikasi-registrasi-acara-dan-manajemen-peserta-mice',
                'title' => 'Aplikasi Registrasi Acara & Manajemen Peserta Konferensi',
                'excerpt' => 'Sistem check-in QR, manajemen jadwal sesi paralel, serta rekapitulasi kehadiran peserta seminar nasional.',
                'client' => 'Divisi Manajemen Acara BATANI',
                'technologies' => ['Laravel', 'Inertia', 'Vue 3', 'QR Code'],
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 80,
            ],
            [
                'slug' => 'sistem-pendukung-keputusan-transportasi-logistik-daerah',
                'title' => 'Sistem Pendukung Keputusan Rute Logistik & Transportasi Daerah',
                'excerpt' => 'Pemodelan rute distribusi komoditas untuk menekan biaya angkut dan waktu tempuh antar sentra produksi.',
                'client' => 'Mitra Kajian Transportasi Regional',
                'technologies' => ['Python', 'Laravel', 'GeoJSON', 'Vue 3'],
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 85,
            ],
            [
                'slug' => 'portal-data-indikator-keberlanjutan-desa-wisata',
                'title' => 'Portal Pemantauan Indikator Keberlanjutan Desa Wisata',
                'excerpt' => 'Aplikasi penilaian mandiri tata kelola destinasi, dampak ekonomi warga, dan pelestarian lingkungan.',
                'client' => 'Jaringan Desa Wisata Nusantara',
                'technologies' => ['Laravel', 'Vue 3', 'Tailwind CSS', 'MySQL'],
                'thumbnail' => 'seed-samples/research-lab.jpg',
                'days_ago' => 90,
            ],
            [
                'slug' => 'sistem-e-arsip-kontrak-dan-dokumen-proyek-teknik',
                'title' => 'Sistem E-Arsip Kontrak & Dokumen Proyek Keinsinyuran',
                'excerpt' => 'Pengelolaan versi gambar kerja, berita acara progres lapangan, dan kontrol akses dokumen proyek.',
                'client' => 'Mitra Konsultan Teknik Sipil',
                'technologies' => ['Laravel', 'Filament', 'S3 Storage', 'MySQL'],
                'thumbnail' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 95,
            ],
            [
                'slug' => 'api-gateway-telemetri-sensor-pertanian-lintas-mitra',
                'title' => 'API Gateway Telemetri Sensor Pertanian Lintas Mitra',
                'excerpt' => 'Layanan integrasi terstandar dengan autentikasi token dan rate limiting untuk pertukaran data riset.',
                'client' => 'Jaringan Mitra Riset Nasional',
                'technologies' => ['Laravel', 'Redis', 'REST API', 'OpenAPI'],
                'thumbnail' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 100,
            ],
        ];

        foreach ($projects as $item) {
            $publishedAt = now()->subDays($item['days_ago']);

            ItProject::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $authorId,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'description' => '<p>' . $item['excerpt'] . '</p><p>Sistem dikembangkan oleh tim rekayasa perangkat lunak BATANI Innovation Research dengan fokus pada keandalan operasional, keamanan data, dan kemudahan penggunaan oleh tim mitra di lapangan.</p>',
                    'client' => $item['client'],
                    'thumbnail' => $item['thumbnail'],
                    'gallery' => null,
                    'technologies' => $item['technologies'],
                    'project_url' => null,
                    'demo_url' => null,
                    'started_at' => $publishedAt->copy()->subMonths(3)->toDateString(),
                    'completed_at' => $publishedAt->copy()->subDays(5)->toDateString(),
                    'status' => 'published',
                    'published_at' => $publishedAt,
                    'seo_title' => $item['title'],
                    'seo_description' => $item['excerpt'],
                ]
            );
        }
    }

    private function seedAdditionalNews(?int $authorId): void
    {
        $newsItems = [
            [
                'slug' => 'kajian-ketahanan-komunitas-pariwisata-berkelanjutan-jawa-tengah',
                'title' => 'BATANI Gelar Kajian Ketahanan Komunitas & Pariwisata Berkelanjutan di Jawa Tengah',
                'excerpt' => 'Tim peneliti sosial melakukan pemetaan partisipasi masyarakat dan tata kelola destinasi berbasis data lapangan.',
                'image' => 'seed-samples/research-lab.jpg',
                'days_ago' => 31,
            ],
            [
                'slug' => 'evaluasi-sistem-keamanan-siber-portal-layanan-mitra',
                'title' => 'Evaluasi Sistem Keamanan Siber & Audit Infrastruktur Digital Mitra Daerah',
                'excerpt' => 'Pengujian menyeluruh terhadap ketahanan aplikasi web, enkripsi data, dan manajemen hak akses pengguna.',
                'image' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 35,
            ],
            [
                'slug' => 'lokakarya-standardisasi-baterai-kendaraan-listrik-dan-energi-terbarukan',
                'title' => 'Lokakarya Standardisasi Ekosistem Kendaraan Listrik & Penyimpanan Energi Komunitas',
                'excerpt' => 'Diskusi teknis lintas akademisi dan praktisi mengenai kerangka mutu dan keselamatan sistem energi terbarukan.',
                'image' => 'seed-samples/research-lab.jpg',
                'days_ago' => 40,
            ],
            [
                'slug' => 'pengembangan-modul-iot-pemantauan-kualitas-air-irigasi',
                'title' => 'Pengembangan Modul IoT Pemantauan Kualitas Air & Salinitas Saluran Irigasi',
                'excerpt' => 'Prototipe sensor lapangan terbaru mampu mengirim pembacaan pH dan konduktivitas air secara berkala.',
                'image' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 45,
            ],
            [
                'slug' => 'pelatihan-eksekutif-analisis-data-untuk-pengambilan-keputusan',
                'title' => 'Pelatihan Eksekutif Pemanfaatan Analitik Data untuk Pengambilan Keputusan Strategis',
                'excerpt' => 'Program peningkatan kapasitas pimpinan organisasi dalam membaca indikator kinerja berbasis bukti empiris.',
                'image' => 'seed-samples/research-lab.jpg',
                'days_ago' => 50,
            ],
            [
                'slug' => 'pemetaan-potensi-ekonomi-lokal-berbasis-gis-kabupaten-mitra',
                'title' => 'Pemetaan Potensi Ekonomi Lokal Berbasis Sistem Informasi Geografis (WebGIS)',
                'excerpt' => 'Integrasi data spasial dan survei rumah tangga membantu perumusan prioritas pembangunan wilayah.',
                'image' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 55,
            ],
            [
                'slug' => 'uji-ketahanan-perangkat-telemetri-pada-kondisi-cuaca-ekstrem',
                'title' => 'Uji Ketahanan Perangkat Telemetri Surya pada Kondisi Cuaca Ekstrem Dataran Tinggi',
                'excerpt' => 'Evaluasi performa enclosure tahan air dan kestabilan transmisi sinyal LoRa pada musim penghujan.',
                'image' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 60,
            ],
            [
                'slug' => 'kolaborasi-penulisan-artikel-ilmiah-manajemen-mutu-industri',
                'title' => 'Kolaborasi Penulisan Artikel Ilmiah Bidang Manajemen Mutu & Rekayasa Sistem',
                'excerpt' => 'Sinergi tim ahli BATANI bersama peneliti perguruan tinggi menghasilkan publikasi terindeks internasional.',
                'image' => 'seed-samples/research-lab.jpg',
                'days_ago' => 65,
            ],
            [
                'slug' => 'seminar-nasional-transformasi-digital-dan-rekayasa-transportasi',
                'title' => 'Seminar Nasional Transformasi Digital & Perencanaan Sistem Transportasi Terpadu',
                'excerpt' => 'Forum pertukaran gagasan mengenai mobilitas berkelanjutan, desain ruang publik, dan integrasi data.',
                'image' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 70,
            ],
            [
                'slug' => 'pendampingan-implementasi-sop-pengolahan-data-survei-lapangan',
                'title' => 'Pendampingan Implementasi SOP Pengolahan & Validasi Data Survei Lapangan',
                'excerpt' => 'Standarisasi alur verifikasi data primer untuk menjaga akurasi hasil riset sosial dan ekonomi.',
                'image' => 'seed-samples/research-lab.jpg',
                'days_ago' => 75,
            ],
            [
                'slug' => 'rilis-pembaruan-aplikasi-monitoring-proyek-dan-dokumentasi',
                'title' => 'Rilis Pembaruan Aplikasi Monitoring Progres Proyek & Dokumentasi Lapangan',
                'excerpt' => 'Fitur pelaporan berkala kini dilengkapi lampiran koordinat lokasi dan ringkasan capaian mingguan.',
                'image' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 80,
            ],
            [
                'slug' => 'studi-kelayakan-desain-arsitektur-ruang-kolaborasi-riset',
                'title' => 'Studi Kelayakan & Desain Arsitektur Ruang Kolaborasi Riset Terpadu',
                'excerpt' => 'Perencanaan tata ruang fungsional yang memadukan area laboratorium, ruang pelatihan, dan pusat inovasi.',
                'image' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 85,
            ],
            [
                'slug' => 'kegiatan-asesmen-dampak-sosio-ekonomi-pemulihan-kawasan-wisata',
                'title' => 'Asesmen Dampak Sosio-Ekonomi & Rekomendasi Pemulihan Kawasan Wisata Pasca-Bencana',
                'excerpt' => 'Tim ahli menyusun kajian pemulihan UMKM dan pekerja sektor pariwisata berbasis wawancara pemangku kepentingan.',
                'image' => 'seed-samples/research-lab.jpg',
                'days_ago' => 90,
            ],
            [
                'slug' => 'pelatihan-pengoperasian-drone-pemetaan-untuk-tenaga-teknis',
                'title' => 'Pelatihan Pengoperasian Drone Pemetaan & Pengolahan Citra Multispektral',
                'excerpt' => 'Peningkatan keterampilan teknis tim lapangan dalam perencanaan jalur terbang dan kalibrasi kamera.',
                'image' => 'seed-samples/agri-drone.jpg',
                'days_ago' => 95,
            ],
            [
                'slug' => 'rapat-koordinasi-tahunan-pengembangan-teknologi-tepat-guna',
                'title' => 'Rapat Koordinasi Tahunan Roadmap Riset & Pengembangan Teknologi Tepat Guna',
                'excerpt' => 'Penetapan fokus riset terapan, penguatan infrastruktur digital, dan perluasan kemitraan strategis.',
                'image' => 'seed-samples/smart-farming.jpg',
                'days_ago' => 100,
            ],
        ];

        foreach ($newsItems as $index => $item) {
            $publishedAt = now()->subDays($item['days_ago']);

            News::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'user_id' => $authorId,
                    'title' => $item['title'],
                    'excerpt' => $item['excerpt'],
                    'content' => '<p>' . $item['excerpt'] . '</p><p>Kegiatan ini merupakan bagian dari komitmen BATANI Innovation Research dalam memperkuat kolaborasi riset terapan, pengembangan teknologi informasi, serta pendampingan berbasis bukti bagi mitra di berbagai daerah.</p>',
                    'featured_image' => $item['image'],
                    'status' => 'published',
                    'published_at' => $publishedAt,
                    'seo_title' => $item['title'],
                    'seo_description' => $item['excerpt'],
                    'views_count' => 80 + ($index * 11),
                ]
            );
        }
    }
}
