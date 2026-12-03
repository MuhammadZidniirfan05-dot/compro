<?php

namespace Database\Seeders;

use App\Models\Achievement;
use App\Models\CompanyValue;
use App\Models\OrganizationUnit;
use App\Models\TeamMember;
use Illuminate\Database\Seeder;

class CompanyProfileSampleSeeder extends Seeder
{
    public function run(): void
    {
        // 1. NILAI PERUSAHAAN
        $values = [
            [
                'slug' => 'integritas-ilmiah',
                'title' => 'Integritas Ilmiah',
                'description' => 'Setiap kajian dan rekomendasi disusun berdasarkan metodologi riset yang jujur, terukur, dan dapat dipertanggungjawabkan secara akademik.',
                'icon' => 'Riset',
                'sort_order' => 1,
                'is_active' => true,
            ],
            [
                'slug' => 'inovasi-terapan',
                'title' => 'Inovasi Terapan',
                'description' => 'Menerjemahkan ide penelitian menjadi prototipe perangkat IoT dan sistem digital yang siap pakai di lapangan.',
                'icon' => 'Inovasi',
                'sort_order' => 2,
                'is_active' => true,
            ],
            [
                'slug' => 'kolaborasi-terbuka',
                'title' => 'Kolaborasi Terbuka',
                'description' => 'Membangun kemitraan aktif bersama akademisi, pemerintah daerah, komunitas tani, dan sektor industri.',
                'icon' => 'Kemitraan',
                'sort_order' => 3,
                'is_active' => true,
            ],
            [
                'slug' => 'ketepatan-data',
                'title' => 'Ketepatan Data',
                'description' => 'Mengutamakan akurasi sensor, validasi empiris, dan analitik data real-time sebagai dasar pengambilan keputusan.',
                'icon' => 'Data',
                'sort_order' => 4,
                'is_active' => true,
            ],
            [
                'slug' => 'keberlanjutan',
                'title' => 'Keberlanjutan',
                'description' => 'Merancang solusi teknologi ramah lingkungan yang efisien energi dan mendukung ketahanan pangan jangka panjang.',
                'icon' => 'Hijau',
                'sort_order' => 5,
                'is_active' => true,
            ],
            [
                'slug' => 'dampak-nyata',
                'title' => 'Dampak Nyata',
                'description' => 'Mengukur keberhasilan riset dari manfaat konkret yang dirasakan langsung oleh mitra dan masyarakat luas.',
                'icon' => 'Dampak',
                'sort_order' => 6,
                'is_active' => true,
            ],
        ];

        foreach ($values as $value) {
            CompanyValue::updateOrCreate(
                ['slug' => $value['slug']],
                $value
            );
        }

        // 2. DIREKTUR EKSEKUTIF
        TeamMember::updateOrCreate(
            ['slug' => 'dr-ahmad-fauzan-pratama'],
            [
                'name' => 'Dr. Ahmad Fauzan Pratama, M.Sc.',
                'member_type' => 'executive_director',
                'position' => 'Direktur Eksekutif BATANI',
                'expertise' => 'Pertanian Presisi & Kebijakan Riset Terapan',
                'biography' => 'Memimpin arah strategis penelitian, hilirisasi teknologi IoT pertanian, dan kemitraan kelembagaan BATANI Innovation Research bersama pemerintah daerah, perguruan tinggi, serta industri agritech nasional.',
                'photo' => null,
                'email' => 'direktur@batani.id',
                'linkedin_url' => 'https://www.linkedin.com',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        // 3. TIM AHLI
        $experts = [
            [
                'slug' => 'ir-siti-rahmawati-mt',
                'name' => 'Ir. Siti Rahmawati, M.T.',
                'member_type' => 'expert',
                'position' => 'Peneliti Utama IoT & Sensor',
                'expertise' => 'Embedded System & Telemetri Lapangan',
                'biography' => 'Berpengalaman merancang jaringan sensor tanah nirkabel berbasis LoRaWAN dan stasiun cuaca otomatis bertenaga surya.',
                'sort_order' => 1,
            ],
            [
                'slug' => 'bagas-wicaksono-skom-mcs',
                'name' => 'Bagas Wicaksono, S.Kom., M.Cs.',
                'member_type' => 'expert',
                'position' => 'Lead Software Architect',
                'expertise' => 'Sistem Informasi & Analitik Spasial',
                'biography' => 'Mengembangkan platform dashboard pemantauan lahan, sistem informasi riset, dan integrasi API data telemetri.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'dr-nadia-kusuma-mp',
                'name' => 'Dr. Nadia Kusuma, M.P.',
                'member_type' => 'expert',
                'position' => 'Koordinator Kajian Agronomi',
                'expertise' => 'Agronomi Berkelanjutan & Evaluasi Dampak',
                'biography' => 'Menyusun metodologi uji coba lapangan, analisis produktivitas komoditas, serta dokumen rekomendasi kebijakan daerah.',
                'sort_order' => 3,
            ],
        ];

        foreach ($experts as $expert) {
            TeamMember::updateOrCreate(
                ['slug' => $expert['slug']],
                array_merge($expert, [
                    'photo' => null,
                    'email' => null,
                    'linkedin_url' => 'https://www.linkedin.com',
                    'is_active' => true,
                ])
            );
        }

        // 4. STRUKTUR ORGANISASI
        $root = OrganizationUnit::updateOrCreate(
            ['slug' => 'direktorat-eksekutif-batani'],
            [
                'parent_id' => null,
                'name' => 'Direktorat Eksekutif BATANI',
                'position' => 'Pimpinan Utama',
                'leader_name' => 'Dr. Ahmad Fauzan Pratama, M.Sc.',
                'description' => 'Mengkoordinasikan arah kebijakan riset, tata kelola organisasi, dan kemitraan strategis.',
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        $childUnits = [
            [
                'slug' => 'divisi-riset-kajian-ilmiah',
                'name' => 'Divisi Riset & Kajian Ilmiah',
                'position' => 'Kepala Divisi Riset',
                'leader_name' => 'Dr. Nadia Kusuma, M.P.',
                'description' => 'Pelaksanaan penelitian lapangan, kajian kebijakan, dan penyusunan publikasi ilmiah.',
                'sort_order' => 2,
            ],
            [
                'slug' => 'divisi-rekayasa-teknologi-iot',
                'name' => 'Divisi Rekayasa Teknologi & IoT',
                'position' => 'Kepala Divisi Teknologi',
                'leader_name' => 'Ir. Siti Rahmawati, M.T.',
                'description' => 'Rancang bangun prototipe sensor, sistem telemetri mandiri, dan pengujian perangkat keras.',
                'sort_order' => 3,
            ],
            [
                'slug' => 'divisi-sistem-digital-data',
                'name' => 'Divisi Sistem Digital & Data',
                'position' => 'Kepala Divisi IT',
                'leader_name' => 'Bagas Wicaksono, S.Kom., M.Cs.',
                'description' => 'Pengembangan aplikasi web, dashboard analitik, dan infrastruktur data terpadu.',
                'sort_order' => 4,
            ],
        ];

        foreach ($childUnits as $unit) {
            OrganizationUnit::updateOrCreate(
                ['slug' => $unit['slug']],
                array_merge($unit, [
                    'parent_id' => $root->id,
                    'is_active' => true,
                ])
            );
        }

        // 5. PENCAPAIAN
        $achievements = [
            [
                'slug' => 'penghargaan-inovasi-agritech-2025',
                'title' => 'Penghargaan Inovasi Teknologi Pertanian Presisi',
                'description' => 'Apresiasi atas pengembangan sistem pemantauan kelembaban tanah dan irigasi otomatis berbasis LoRa untuk lahan hortikultura.',
                'issuer' => 'Forum Riset & Inovasi Daerah',
                'achieved_at' => '2025-11-18',
                'sort_order' => 1,
            ],
            [
                'slug' => 'implementasi-15-titik-telemetri-mandiri',
                'title' => 'Implementasi 15 Titik Stasiun Telemetri Mandiri',
                'description' => 'Pemasangan stasiun cuaca mikro bertenaga surya di kawasan sentra pertanian mitra lintas kabupaten.',
                'issuer' => 'Program Kemitraan Lapangan BATANI',
                'achieved_at' => '2025-07-09',
                'sort_order' => 2,
            ],
            [
                'slug' => 'publikasi-indeks-ketahanan-lingkungan-2024',
                'title' => 'Penerbitan Seri Kajian Indeks Sosial & Lingkungan',
                'description' => 'Penyusunan dan diseminasi dokumen kajian metodologis bersama pemerintah daerah dan mitra akademik.',
                'issuer' => 'Konsorsium Riset Terapan',
                'achieved_at' => '2024-12-04',
                'sort_order' => 3,
            ],
        ];

        foreach ($achievements as $achievement) {
            Achievement::updateOrCreate(
                ['slug' => $achievement['slug']],
                array_merge($achievement, [
                    'image' => null,
                    'is_active' => true,
                ])
            );
        }
    }
}
