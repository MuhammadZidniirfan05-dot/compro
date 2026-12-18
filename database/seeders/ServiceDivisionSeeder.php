<?php

namespace Database\Seeders;

use App\Models\ServiceDivision;
use Illuminate\Database\Seeder;

class ServiceDivisionSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            [
                'slug' => 'ti-keamanan-digital',
                'code' => '01',
                'short_label' => 'TI & Keamanan',
                'name' => 'Divisi Sistem Informasi, Teknologi Informasi dan Keamanan Digital',
                'summary' => 'Penguatan infrastruktur teknologi informasi, keamanan siber, tata kelola sistem, dan otentikasi digital.',
                'image' => null,
                'layout_variant' => 'overlap-right',
                'highlights' => [],
                'sort_order' => 1,
                'is_active' => true,
                'services' => [
                    [
                        'title' => 'Keamanan Informasi & Siber',
                        'description' => 'Audit infrastruktur TI, uji penetrasi sistem, dan pendampingan kepatuhan standar keamanan data (seperti ISO 27001).',
                    ],
                    [
                        'title' => 'Tata Kelola & Masterplan TI',
                        'description' => 'Perencanaan cetak biru teknologi perusahaan, manajemen fasilitas komputer, dan pendampingan transformasi digital.',
                    ],
                    [
                        'title' => 'Layanan Sertifikat Elektronik',
                        'description' => 'Penyediaan infrastruktur dan dukungan operasional untuk otentikasi identitas digital dan tanda tangan elektronik yang aman dan sah.',
                    ],
                    [
                        'title' => 'Sistem Informasi (Software) & Infrastruktur Teknologi Informasi',
                        'description' => 'Perancangan dan pembangunan sistem informasi terpadu, didukung penyediaan infrastruktur jaringan, server, dan cloud.',
                    ],
                ],
            ],
            [
                'slug' => 'manajemen-sdm',
                'code' => '02',
                'short_label' => 'Manajemen & SDM',
                'name' => 'Divisi Konsultasi Manajemen & Pengembangan SDM',
                'summary' => 'Perumusan strategi bisnis, penyusunan SOP, pelatihan eksekutif, hingga penyaluran tenaga kerja global.',
                'image' => null,
                'layout_variant' => 'bento-top',
                'highlights' => ['Strategi & SOP', 'Training Center', 'Penempatan Global'],
                'sort_order' => 2,
                'is_active' => true,
                'services' => [
                    [
                        'title' => 'Konsultasi Manajemen & Operasional',
                        'description' => 'Pendampingan perumusan strategi bisnis, penyusunan SOP, dan optimalisasi tata kelola organisasi.',
                    ],
                    [
                        'title' => 'Pelatihan Bisnis & Eksekutif (Training Center)',
                        'description' => 'Penyelenggaraan in-house training, upgrading, dan lokakarya untuk peningkatan kapasitas SDM dan manajemen.',
                    ],
                    [
                        'title' => 'Seleksi & Penempatan Tenaga Kerja Global',
                        'description' => 'Layanan asesmen, rekrutmen, dan penyaluran tenaga kerja profesional untuk memenuhi kebutuhan pasar luar negeri.',
                    ],
                ],
            ],
            [
                'slug' => 'arsitektur-teknik-transportasi',
                'code' => '03',
                'short_label' => 'Arsitektur & Teknik',
                'name' => 'Divisi Arsitektur, Keinsinyuran & Transportasi',
                'summary' => 'Perancangan desain arsitektur, studi kelayakan keinsinyuran, dan perencanaan sistem transportasi terpadu.',
                'image' => null,
                'layout_variant' => 'navy-glass',
                'highlights' => [],
                'sort_order' => 3,
                'is_active' => true,
                'services' => [
                    [
                        'title' => 'Desain Arsitektur',
                        'description' => 'Perencanaan, perancangan ruang, dan desain visual bangunan yang fungsional serta estetis untuk berbagai kebutuhan proyek.',
                    ],
                    [
                        'title' => 'Keinsinyuran & Konsultasi Teknis (Engineering)',
                        'description' => 'Studi kelayakan teknis, manajemen proyek, dan pengawasan konstruksi infrastruktur.',
                    ],
                    [
                        'title' => 'Konsultasi Sistem Transportasi',
                        'description' => 'Analisis efisiensi rute, perencanaan sistem transportasi terpadu, dan optimasi logistik operasional.',
                    ],
                ],
            ],
            [
                'slug' => 'manajemen-acara',
                'code' => '04',
                'short_label' => 'Event (MICE)',
                'name' => 'Divisi Manajemen Acara (Event Management)',
                'summary' => 'Pengelolaan agenda korporasi, rapat kerja, konferensi, pameran, dan perjalanan insentif secara profesional.',
                'image' => null,
                'layout_variant' => 'showcase-center',
                'highlights' => ['Raker & Konferensi', 'Pameran & Expo', 'Insentif Korporasi'],
                'sort_order' => 4,
                'is_active' => true,
                'services' => [
                    [
                        'title' => 'Penyelenggaraan MICE',
                        'description' => 'Manajemen profesional dan event organizing menyeluruh untuk Rapat Kerja (Raker), konferensi, pameran, hingga perjalanan insentif perusahaan.',
                    ],
                ],
            ],
        ];

        foreach ($divisions as $division) {
            ServiceDivision::query()->updateOrCreate(
                ['slug' => $division['slug']],
                $division
            );
        }
    }
}
