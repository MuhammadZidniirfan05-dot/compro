<?php

namespace Database\Seeders;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;

class ExpertCvSeeder extends Seeder
{
    public function run(): void
    {
        $experts = [
            [
                'slug' => 'dwi-sugiharti-phd',
                'match_name' => 'Dwi Sugiharti',
                'name' => 'Dwi Sugiharti, PhD.',
                'position' => 'Adjunct Research Fellow (Honorary) & Peneliti Manajemen Pariwisata',
                'expertise' => 'Tourism Governance · Community-Based Tourism · Stakeholder Collaboration · Regional Development',
                'email' => 'dwi.sugiharti@my.jcu.edu.au',
                'biography' => 'PhD-qualified researcher in Management and Tourism with expertise in tourism governance, community-based tourism, stakeholder collaboration, socioeconomic development and regional tourism planning across Indonesia and Australia.',
                'sort_order' => 4,
                'is_active' => true,
                'cv_data' => [
                    'institution' => 'James Cook University (JCU), Australia — College of Business, Law and Governance',
                    'nidn' => 'ORCID: 0000-0002-9731-3032',
                    'phone' => '+61 421 656 250',
                    'google_scholar_url' => 'https://scholar.google.com/Dwi%20Sugiharti',
                    'orcid_url' => 'https://orcid.org/0000-0002-9731-3032',
                    'summary' => "PhD-qualified researcher in Management and Tourism with expertise in tourism governance, community-based tourism, stakeholder collaboration, socioeconomic development and regional tourism planning.\n\nBrings academic research experience and practical professional backgrounds in regional development planning, community engagement and stakeholder coordination across Indonesia and Australia. Experienced in qualitative and quantitative research, policy analysis, tourism development, visitor research and socioeconomic perspectives on community resilience and regional development. Currently an Adjunct Research Fellow (Honorary) at James Cook University, contributing to academic research and collaborative scholarly activities.",
                    'skills' => [
                        'Tourism Governance',
                        'Community-Based Tourism',
                        'Stakeholder Collaboration',
                        'Regional Development Planning',
                        'Mixed-Methods Research',
                        'NVivo, SPSS & Stata',
                        'Policy Analysis',
                    ],
                    'core_capabilities' => [
                        [
                            'title' => 'Research Design and Methodological Expertise',
                            'description' => 'Designing and conducting qualitative and mixed-methods research, including systematic literature reviews, policy and document analysis, semi-structured interviews, surveys and thematic analysis.',
                        ],
                        [
                            'title' => 'Environmental Governance and Regional Development Research',
                            'description' => 'Applying social science perspectives to governance, institutional coordination, regional development and place-based policy research, including tourism planning frameworks and assessments of local development potential.',
                        ],
                        [
                            'title' => 'Qualitative and Quantitative Data Analysis',
                            'description' => 'Analysing qualitative data using NVivo and quantitative data using SPSS and Stata, including descriptive statistics and linear regression, and synthesising findings to inform research and policy discussions.',
                        ],
                        [
                            'title' => 'Institutional Analysis and Stakeholder Collaboration',
                            'description' => 'Examining institutional arrangements, stakeholder relationships and collaborative processes; facilitating multi-stakeholder consultations and engagement across government, higher education, industry and community organisations.',
                        ],
                        [
                            'title' => 'Researcher Development and HDR Engagement',
                            'description' => 'Initiating and facilitating HDR student discussions on research milestones, research grant opportunities, student wellbeing and academic support, and encouraging peer learning and exchange within the research community.',
                        ],
                        [
                            'title' => 'Research Communication, Policy Translation and Reporting',
                            'description' => 'Communicating research findings through academic publications, conference presentations, research reports and stakeholder discussions, with the ability to translate research evidence into practical insights.',
                        ],
                    ],
                    'education' => [
                        [
                            'degree' => 'PhD, Management and Commerce',
                            'period' => '2019 – 2025',
                            'institution' => 'James Cook University, Australia',
                            'field' => 'Tourism Development and Community Resilience',
                        ],
                        [
                            'degree' => 'Master of Economics',
                            'period' => '2012 – 2013',
                            'institution' => 'Kobe University, Japan',
                            'field' => 'Economic Development and Policies',
                        ],
                        [
                            'degree' => 'Master of Economics of Development',
                            'period' => '2011 – 2012',
                            'institution' => 'Gadjah Mada University, Indonesia',
                            'field' => 'Local Development',
                        ],
                        [
                            'degree' => 'Bachelor of Economics',
                            'period' => '1994 – 1999',
                            'institution' => 'Gadjah Mada University, Indonesia',
                            'field' => 'Economics and Development Studies',
                        ],
                    ],
                    'experience' => [
                        [
                            'role' => 'Adjunct Research Fellow (Honorary)',
                            'period' => 'October 2026 – Present',
                            'organization' => 'College of Business, Law and Governance, James Cook University, Australia',
                            'description' => "• Contribute to academic research and collaborative scholarly activities within the College of Business, Law and Governance.\n• Engage in collaborative research initiatives, manuscript development and scholarly activities aligned with research interests in tourism, governance, regional development and socioeconomic sustainability.\n• Support research collaboration and the development of academic outputs and research initiatives.",
                        ],
                        [
                            'role' => 'Expert Panel Member',
                            'period' => 'January 2025 – Present',
                            'organization' => 'Disaster Risk Reduction Centre, Universitas Indonesia (Remotely)',
                            'description' => "• Conducted a socioeconomic impact assessment of a flood disaster affecting the Guci tourism attraction in Central Java in January 2026, examining its implications for tourism businesses, supporting MSMEs, workers and the local economy.\n• Developed evidence-informed recommendations for tourism recovery and presented proposed recovery measures to the Central Java Provincial Government.\n• Contributed research-informed perspectives to support government recovery planning, with attention to restoring tourism-related economic activities and strengthening local economic resilience.",
                        ],
                        [
                            'role' => 'Outreach Officer',
                            'period' => 'January 2026 – June 2026',
                            'organization' => 'Queensland Migrant WorkWise',
                            'description' => "• Conducted community outreach activities and information sessions for temporary visa holders.\n• Collaborated with trade unions, employer associations, government agencies, multicultural networks and community organisations.\n• Responded to workplace-related enquiries, documented issues and contributed to monitoring, evaluation and reporting activities.",
                        ],
                        [
                            'role' => 'Student Engagement Officer',
                            'period' => 'March – October 2025',
                            'organization' => 'Study Cairns, Australia',
                            'description' => "• Designed, coordinated and promoted 3–4 student engagement activities each month.\n• Coordinated an International Student Ambassador network across schools, colleges and universities.\n• Provided individual support to international students and prepared weekly/monthly activity and budget reports.",
                        ],
                        [
                            'role' => 'Doctoral Researcher (PhD in Management and Tourism)',
                            'period' => 'September 2019 – August 2025',
                            'organization' => 'James Cook University (JCU), Australia',
                            'description' => "• Conducted a thesis-by-publication comprising six studies examining the socioeconomic impacts of community-based tourism in villages surrounding Borobudur Temple, Central Java, Indonesia.\n• Designed and implemented qualitative and mixed-methods research using systematic literature reviews, policy and document analysis, netnography, semi-structured interviews and visitor surveys.",
                        ],
                        [
                            'role' => 'HDR Representative',
                            'period' => 'March 2021 – February 2022',
                            'organization' => 'College of Business, Law and Governance, James Cook University',
                            'description' => "• Proposed and initiated discussion sessions for HDR students on research milestones, wellbeing, support, and grant opportunities.\n• Facilitated peer exchange and brought HDR student perspectives into College discussions.",
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'dr-dana-prianjani-st-mt',
                'match_name' => 'Dana Prianjani',
                'name' => 'Dr. Dana Prianjani, S.T., M.T.',
                'position' => 'Dosen Tetap & Peneliti — Fakultas Teknologi Industri UNISSULA',
                'expertise' => 'Teknik Industri · Standardisasi (SNI) · Manajemen Mutu · Sistem Energi Terbarukan & Kendaraan Listrik',
                'email' => 'danaprianjani@unissula.ac.id',
                'biography' => 'Akademisi dan peneliti berkualifikasi Doktor (S3) Teknik Industri dari ITS dengan fokus riset perancangan kerangka standardisasi teknis (SNI), pengendalian dan penjaminan mutu, serta pengembangan sosio-ekonomi kendaraan listrik dan penyimpanan energi komunitas.',
                'sort_order' => 5,
                'is_active' => true,
                'cv_data' => [
                    'institution' => 'Program Studi Sarjana (S1) Teknik Industri, Fakultas Teknologi Industri, Universitas Islam Sultan Agung (UNISSULA)',
                    'nidn' => 'NIDN: 0626019302 · SINTA: 6770599',
                    'office_address' => 'Gedung FTI UNISSULA, Jl. Raya Kaligawe Km. 4, Semarang 50112, Jawa Tengah',
                    'google_scholar_url' => 'https://scholar.google.com/citations?user=K1XV_rsAAAAJ&hl=id&oi=ao',
                    'sinta_url' => 'https://sinta.kemdiktisaintek.go.id/authors/profile/6770599',
                    'pddikti_url' => 'https://pddikti.kemdiktisaintek.go.id/detail-dosen/mRc9lsC4CHdvPUSyu9JDWM7yLytRewSqYO7EKWPQQLLLcR-HqqzG75WZ1mN3xjzd0xOjTg==',
                    'summary' => "Akademisi dan peneliti berkualifikasi Doktor (S3) Teknik Industri dari Institut Teknologi Sepuluh Nopember (ITS) dengan fondasi akademik Sarjana (S1) dan Magister (S2) Teknik Industri dari Universitas Sebelas Maret (UNS). Memiliki pengalaman riset dan kajian strategis dalam perancangan kerangka standardisasi teknis serta Standar Nasional Indonesia (SNI), pengendalian dan penjaminan mutu, serta pengembangan sosio-ekonomi kendaraan listrik (Electric Vehicles) dan penyimpanan energi komunitas (Community Energy Storage).\n\nMemiliki keunggulan dalam memadukan metode analisis sistem industri berbasis bukti empiris—meliputi metode Delphi, pemodelan kuantitatif (SEM-PLS & analisis multivariat), serta pemetaan pemangku kepentingan—untuk mendukung penyusunan kebijakan publik, studi kelayakan teknis, serta pendampingan peningkatan mutu dan produktivitas industri.",
                    'skills' => [
                        'Standardisasi & Pengembangan SNI',
                        'Kendaraan Listrik & Ekosistem Baterai',
                        'Energi Terbarukan & Community Energy Storage',
                        'Pengendalian & Penjaminan Mutu',
                        'SmartPLS 4 (SEM-PLS)',
                        'Statistical Process Control (SPC)',
                        'Fault Tree Analysis (FTA)',
                        'Outcome-Based Education (OBE)',
                    ],
                    'core_capabilities' => [
                        [
                            'title' => 'Standardisasi & Pengembangan SNI',
                            'description' => 'Perancangan kerangka standardisasi teknis, persyaratan pengujian produk, dan harmonisasi standar untuk sel baterai traksi kendaraan listrik serta sistem tukar baterai (battery swapping).',
                        ],
                        [
                            'title' => 'Kendaraan Listrik & Ekosistem Baterai',
                            'description' => 'Perencanaan rantai pasok berkelanjutan (sustainable supply chain) untuk kendaraan listrik roda dua maupun residensial.',
                        ],
                        [
                            'title' => 'Energi Terbarukan & Community Energy Storage',
                            'description' => 'Analisis faktor sosio-ekonomi dalam pembentukan komunitas energi terbarukan, keterlibatan masyarakat (citizen engagement), serta penerapan penyimpanan energi komunitas untuk mendukung kebijakan Net Zero Emission.',
                        ],
                        [
                            'title' => 'Pengendalian & Penjaminan Mutu',
                            'description' => 'Pengendalian mutu proses industri maupun pendidikan tinggi, penerapan Statistical Process Control (SPC), Fault Tree Analysis (FTA), serta pengembangan kurikulum berbasis Outcome-Based Education (OBE).',
                        ],
                        [
                            'title' => 'Pemodelan Kuantitatif & Multivariat',
                            'description' => 'SmartPLS 4 (Structural Equation Modeling – Partial Least Squares / SEM-PLS).',
                        ],
                        [
                            'title' => 'Rekayasa Mutu & Standardisasi',
                            'description' => 'Statistical Process Control (SPC), Fault Tree Analysis (FTA), Workload Analysis, perancangan dokumen Standar Nasional Indonesia (SNI), serta pengembangan kurikulum berbasis Outcome-Based Education (OBE).',
                        ],
                    ],
                    'education' => [
                        [
                            'degree' => 'Doktor (S3) — Teknik Industri',
                            'period' => 'S3',
                            'institution' => 'Institut Teknologi Sepuluh Nopember (ITS), Surabaya',
                            'field' => 'Sistem Penyimpanan Energi Komunitas (Community Energy Storage) & Kebijakan Energi Terbarukan',
                        ],
                        [
                            'degree' => 'Magister (S2) — Teknik Industri (M.T.)',
                            'period' => 'S2',
                            'institution' => 'Universitas Sebelas Maret (UNS), Surakarta',
                            'field' => 'Model Perancangan Standar Nasional Indonesia (SNI) Baterai Swap',
                        ],
                        [
                            'degree' => 'Sarjana (S1) — Teknik Industri (S.T.)',
                            'period' => 'S1',
                            'institution' => 'Universitas Sebelas Maret (UNS), Surakarta',
                            'field' => 'Model Perancangan Standar Nasional Indonesia (SNI) Sel Baterai Khusus Kendaraan Listrik',
                        ],
                    ],
                    'experience' => [
                        [
                            'role' => 'Dosen Tetap Program Studi Sarjana (S1) Teknik Industri',
                            'period' => 'Aktif',
                            'organization' => 'Fakultas Teknologi Industri, Universitas Islam Sultan Agung (UNISSULA), Semarang (NIDN: 0626019302)',
                            'description' => 'Mengampu mata kuliah yang relevan dengan analisis kuantitatif dan manajemen mutu, antara lain Pengendalian dan Penjaminan Mutu, Statistika 1, Statistika 2, Metodologi Penelitian, Renewable Energy, serta Praktikum Statistika.',
                        ],
                        [
                            'role' => 'Anggota Peneliti Bidang Renewable Energy System',
                            'period' => '2026 – 2030',
                            'organization' => 'Center of Sustainable Manufacture, Fakultas Teknologi Industri UNISSULA (SK Rektor UNISSULA Nomor 0935/E/SA/I/2026)',
                            'description' => 'Melaksanakan kegiatan penelitian dan pengembangan inovasi di bidang sistem energi terbarukan dan manufaktur berkelanjutan.',
                        ],
                    ],
                    'researches' => [
                        [
                            'year' => '2025',
                            'role' => 'Ketua Peneliti',
                            'title' => 'Analisis Delphi dan Survei Sosial terhadap Faktor Sosio-Ekonomi pada Pembentukan Komunitas Energi Terbarukan di Indonesia',
                            'institution' => 'Penelitian Internal PT (PIPT) UNISSULA',
                        ],
                        [
                            'year' => '2025',
                            'role' => 'Anggota Peneliti',
                            'title' => 'Model Pemetaan Permasalahan Wisata Religi Berbasis Sustainable Tourism Management (STM): Studi Pendahuluan Pengembangan Indikator Keberlanjutan Wisata Religi Walisongo',
                            'institution' => 'Penelitian Internal PT (PIPT) UNISSULA',
                        ],
                        [
                            'year' => '2024',
                            'role' => 'Ketua Peneliti',
                            'title' => 'Studi Literatur Komunitas Penyimpanan Energi untuk Mendukung Kebijakan Net Zero Emission',
                            'institution' => 'Penelitian Internal PT (PI-PT) UNISSULA',
                        ],
                        [
                            'year' => '2024',
                            'role' => 'Anggota Peneliti',
                            'title' => 'Analisa Pemilihan Maskapai Penerbangan Berdasarkan Penilaian Kepuasan Konsumen Menggunakan Metode Airline Quality Service (AIRQUAL) dan Analytical Hierarchy Process (AHP)',
                            'institution' => 'Penelitian Internal PT (PI-PT) UNISSULA',
                        ],
                        [
                            'year' => '2022',
                            'role' => 'Ketua Peneliti',
                            'title' => 'Pengukuran Pengaruh Tingkat Kepuasan Mahasiswa pada Proses Pendidikan Program Studi Teknik Industri UNISSULA terhadap IPK Mahasiswa',
                            'institution' => 'Penelitian Internal PT UNISSULA',
                        ],
                        [
                            'year' => '2022',
                            'role' => 'Anggota Peneliti',
                            'title' => 'Penentuan Jumlah Tenaga Kerja Optimal Berdasarkan Workload Analysis dan Pertimbangan Tingkat Insentif',
                            'institution' => 'Penelitian Internal PT UNISSULA',
                        ],
                    ],
                    'publication_metrics' => [
                        [
                            'source' => 'Scopus',
                            'documents' => '5',
                            'citations' => '51',
                            'h_index' => '4',
                            'notes' => 'i10-Index: 3',
                        ],
                        [
                            'source' => 'Google Scholar',
                            'documents' => '20',
                            'citations' => '91',
                            'h_index' => '5',
                            'notes' => 'i10-Index: 4',
                        ],
                        [
                            'source' => 'SINTA Kemdiktisaintek',
                            'documents' => 'ID: 6770599',
                            'citations' => '—',
                            'h_index' => '—',
                            'notes' => 'SINTA Score Overall: 157 (3Yr: 30)',
                        ],
                    ],
                    'publications' => [
                        [
                            'citation' => 'Rahutama, I., Sagaf, M., Marlyana, N., Prianjani, D., & Mohammad, G. (2026). Dari Sekolah ke Dunia Kerja: Profesionalisme, Etika dan Keselamatan. Society: Jurnal Pengabdian dan Pemberdayaan Masyarakat, 7(1), 97–110.',
                        ],
                        [
                            'citation' => 'Prianjani, D., Ciptomulyono, U., & Suef, M. (2024). A Critical Review of Community Energy Storage for Electric Vehicles in Residential Areas. IEEE Technology and Engineering Management Conference – Asia Pacific (TEMSCON ASPAC 2024). (Terindeks Scopus).',
                        ],
                        [
                            'citation' => 'Sutopo, W., Prianjani, D., et al. (2022). Open Innovation in Developing an Early Standardization of Battery Swapping According to the Indonesian National Standard for Electric Motorcycle Applications. Journal of Open Innovation: Technology, Market, and Complexity. (Terindeks Scopus Q1).',
                        ],
                        [
                            'citation' => 'Ernawati, R., & Prianjani, D. (2022). Analisis Risiko Penggunaan Alat Pelindung Diri Pencegah Penularan Covid-19. RADIAL: Jurnal Peradaban Sains, Rekayasa dan Teknologi, 10(1), 120–131.',
                        ],
                        [
                            'citation' => 'Prianjani, D., et al. (2019). Sustainable Supply Chain Planning for Swap Battery System: Case Study Electric Motorcycle Applications in Indonesia. IOP Conference Series: Materials Science and Engineering. (Terindeks Scopus Q3).',
                        ],
                        [
                            'citation' => 'Prianjani, D., Sutopo, W., Fahma, F., & Pujiyanto, E. (2018). Designing Framework for Standardization and Testing Requirements of Battery Swap for Electric Motorcycle Application in Indonesia. International Journal of Applied Science and Engineering, 15. (Terindeks Scopus Q3).',
                        ],
                        [
                            'citation' => 'Prianjani, D., et al. (2017). The Standard Development for the National Standard of Indonesian (SNI) of the Cell Traction Battery Lithium-Ion Ferro Phosphate Secondary for Electric Vehicles Applications. 2nd International Conference of Industrial, Mechanical, Electrical, and Chemical Engineering (ICIMECE). (Terindeks Scopus).',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'dr-rakhmat-bowo-suharto-sh-mh',
                'match_name' => 'Rakhmat Bowo Suharto',
                'name' => 'Dr. Rakhmat Bowo Suharto, S.H., M.H.',
                'position' => 'Tenaga Ahli Hukum Lingkungan, Tata Ruang & Administrasi Negara',
                'expertise' => 'Hukum Lingkungan · Hukum Administrasi Negara · Penataan Ruang · Legal Drafting',
                'email' => 'rakhmatbowo7@gmail.com',
                'photo' => '/images/team/dr-rakhmat-bowo-suharto.jpg',
                'biography' => 'Dosen Fakultas Hukum UNISSULA Semarang sejak 1991 sekaligus Doktor Ilmu Hukum UNDIP yang berpengalaman luas dalam penyusunan naskah akademik dan rancangan peraturan perundang-undangan (legal drafting), kajian hukum lingkungan dan penataan ruang, serta bertugas sebagai Dewan Pakar dan Saksi Ahli di berbagai pengadilan maupun kementerian/lembaga.',
                'sort_order' => 5,
                'is_active' => true,
                'cv_data' => [
                    'institution' => 'Fakultas Hukum Universitas Islam Sultan Agung (UNISSULA), Semarang',
                    'nidn' => 'NIK: 210391029 · Lektor/IIID',
                    'office_address' => 'Jl. Raya Kaligawe Km. 4 Semarang, Jawa Tengah',
                    'cv_pdf' => '/documents/cv-dr-rakhmat-bowo-suharto.pdf',
                    'summary' => "Doktor Ilmu Hukum (UNDIP, 2011) dan dosen Fakultas Hukum UNISSULA Semarang sejak 1991 dengan kepakaran utama di bidang Hukum Lingkungan, Hukum Administrasi Negara, Hukum Tata Negara, Penataan Ruang, serta Legal Drafting.\n\nAktif sebagai Anggota Dewan Pakar Tim Pembinaan KLH/BPLH RI (2025–sekarang), Anggota Komite Audit PTNBH UNDIP (2016–2026), Anggota Tim Teknis Komisi AMDAL Provinsi Jawa Tengah, penulis naskah akademik/peraturan perundang-undangan tingkat daerah hingga nasional, serta Saksi Ahli Hukum Lingkungan dan Tata Usaha Negara. (Ringkasan profil; riwayat lengkap tersedia pada dokumen CV PDF.)",
                    'skills' => [
                        'Hukum Lingkungan',
                        'Hukum Administrasi Negara',
                        'Hukum Tata Negara',
                        'Penataan Ruang & AMDAL',
                        'Legal Drafting & Naskah Akademik',
                        'Kajian Kebijakan Publik',
                        'Saksi Ahli Hukum Lingkungan',
                    ],
                    'core_capabilities' => [
                        [
                            'title' => 'Penyusunan Naskah Akademik & Legal Drafting',
                            'description' => 'Ketua Tim maupun anggota ahli penyusunan puluhan Naskah Akademik, Raperda, Pergub, Perwal, Permen, dan Rancangan Peraturan Pemerintah bersama DPRD, Pemda, serta Kementerian.',
                        ],
                        [
                            'title' => 'Kajian Hukum Lingkungan & Penataan Ruang',
                            'description' => 'Analisis regulasi perlindungan dan pengelolaan lingkungan hidup, AMDAL, pengendalian pemanfaatan ruang (RTRW/KKPR), serta penerapan sanksi administratif lingkungan.',
                        ],
                        [
                            'title' => 'Tata Kelola Pemerintahan & Hukum Administrasi Negara',
                            'description' => 'Pendampingan kebijakan tata kelola pemerintahan daerah, kerja sama antar daerah, pengawasan pelayanan publik, serta audit kelembagaan PTNBH.',
                        ],
                        [
                            'title' => 'Saksi Ahli & Narasumber Nasional',
                            'description' => 'Memberikan keterangan ahli dalam penyelidikan, penyidikan, dan persidangan perkara lingkungan hidup, kehutanan, dan tata usaha negara di berbagai pengadilan di Indonesia.',
                        ],
                    ],
                    'education' => [
                        [
                            'degree' => 'Program Doktor (S3) Ilmu Hukum',
                            'period' => '2011',
                            'institution' => 'Universitas Diponegoro (UNDIP), Semarang',
                            'field' => 'Ilmu Hukum',
                        ],
                        [
                            'degree' => 'Sandwich Program (Doctoral Research)',
                            'period' => '2009',
                            'institution' => 'University of Wollongong, New South Wales, Australia',
                            'field' => 'Environmental & Administrative Law',
                        ],
                        [
                            'degree' => 'Magister Ilmu Hukum (S2)',
                            'period' => '1999',
                            'institution' => 'Universitas Airlangga (UNAIR), Surabaya',
                            'field' => 'Ilmu Hukum',
                        ],
                        [
                            'degree' => 'Sarjana Hukum (S1)',
                            'period' => '1990',
                            'institution' => 'Universitas Gadjah Mada (UGM), Yogyakarta',
                            'field' => 'Ilmu Hukum',
                        ],
                    ],
                    'experience' => [
                        [
                            'role' => 'Anggota Dewan Pakar Tim Pembinaan Penghentian Open Dumping TPA',
                            'period' => '2025 – Sekarang',
                            'organization' => 'Kementerian Lingkungan Hidup / Badan Pengendalian Lingkungan Hidup (KLH/BPLH)',
                            'description' => 'Memberikan pertimbangan pakar terkait aspek hukum dan kebijakan dalam pembinaan penghentian pengelolaan sampah sistem pembuangan terbuka.',
                        ],
                        [
                            'role' => 'Dosen Fakultas Hukum (S1, S2 & S3 Ilmu Hukum)',
                            'period' => '1991 – Sekarang',
                            'organization' => 'Universitas Islam Sultan Agung (UNISSULA), Semarang',
                            'description' => "• Ketua Senat Fakultas Hukum UNISSULA (2021–2022) & Staf Khusus Rektor Bidang Hukum (2019–2022).\n• Anggota Dewan Etik (2018–2022), Kepala Biro Hukum (2017–2018), & Ketua Tim Peraturan UNISSULA (2016–2021).\n• Dekan Fakultas Hukum UNISSULA (2005–2009) & Ketua Pusat Studi Hukum dan Konstitusi FH UNISSULA.",
                        ],
                        [
                            'role' => 'Anggota Komite Audit PTNBH',
                            'period' => '2016 – Maret 2026',
                            'organization' => 'Universitas Diponegoro (UNDIP), Semarang',
                            'description' => 'Melaksanakan fungsi pengawasan, evaluasi tata kelola, dan kepatuhan regulasi pada Perguruan Tinggi Negeri Badan Hukum.',
                        ],
                        [
                            'role' => 'Dosen Pengajar S2/S3 & Anggota Tim Teknis Komisi AMDAL',
                            'period' => '2011 – Sekarang',
                            'organization' => 'UNDIP, UMY, USM, KLH RI & Komisi AMDAL Provinsi Jawa Tengah',
                            'description' => 'Mengajar Hukum Lingkungan & Tata Ruang pada program S2/S3, Anggota Pokja Hukum KLH RI (2011–2014), serta Anggota Tim Teknis Komisi AMDAL Provinsi Jawa Tengah.',
                        ],
                    ],
                    'researches' => [
                        [
                            'year' => '2026',
                            'role' => 'Tim Ahli / Peneliti',
                            'title' => 'Kajian Kebijakan tentang Reposisi Urusan Pemerintahan Bidang Lingkungan Hidup Menjadi Urusan Wajib Pelayanan Dasar',
                            'institution' => 'Kementerian Lingkungan Hidup / BPLH',
                        ],
                        [
                            'year' => '2025',
                            'role' => 'Tim Ahli / Peneliti',
                            'title' => 'Kajian Kewenangan Menteri LH/BPLH dalam Pengawasan RKL-RPL Rinci dan Pengenaan Sanksi Administratif dalam Penyelenggaraan Kawasan',
                            'institution' => 'Kementerian Lingkungan Hidup / BPLH',
                        ],
                        [
                            'year' => '2025',
                            'role' => 'Tim Ahli / Peneliti',
                            'title' => 'Kajian Urgensi Perubahan Permen LHK No. 14 Tahun 2024 & Permen LHK No. P.15/2020 di Kawasan Ekonomi Khusus',
                            'institution' => 'Kementerian Lingkungan Hidup / BPLH',
                        ],
                        [
                            'year' => '2024',
                            'role' => 'Tim Ahli / Peneliti',
                            'title' => 'Kajian Penyusunan Rancangan Peraturan Gubernur tentang Rencana Aksi Ekonomi Kreatif Provinsi Jawa Tengah',
                            'institution' => 'Pemerintah Provinsi Jawa Tengah',
                        ],
                        [
                            'year' => '2024',
                            'role' => 'Tim Ahli / Peneliti',
                            'title' => 'Kajian Penyusunan Peraturan Presiden tentang Kementerian Lingkungan Hidup / Badan Pengendalian Lingkungan Hidup',
                            'institution' => 'Kementerian Lingkungan Hidup dan Kehutanan',
                        ],
                        [
                            'year' => '2020–2021',
                            'role' => 'Tim Penyusun',
                            'title' => 'Penyusunan Rancangan Peraturan Pemerintah tentang Penyelenggaraan Perlindungan dan Pengelolaan Lingkungan Hidup',
                            'institution' => 'Kementerian Lingkungan Hidup dan Kehutanan',
                        ],
                    ],
                    'publications' => [
                        [
                            'citation' => 'Searches in the Indonesian Criminal Procedure System Based on Human Rights Perspective (Penulis Kedua). Jurnal Daulat Hukum, FH UNISSULA, Vol. 9 No. 2, Juni 2026.',
                        ],
                        [
                            'citation' => 'Climate Change Management Regulations as a Progressive Legal Instrument in Protecting Human Rights and the Environment (Third Author). KnE Social Science, 2025.',
                        ],
                        [
                            'citation' => 'Policy Model in the Field of Environmental Protection and Management to Implement the Job Creation Law. Global International Journal of Innovative Research, 2(6).',
                        ],
                        [
                            'citation' => 'Strengthening The Law to Maintain Existence Unitary State of The Republic of Indonesia. International Journal of Law Reconstruction, Vol. 4 No. 1, 2020.',
                        ],
                        [
                            'citation' => 'Formulation Urgency Concerning Administrative Sanction Guideline in Spatial Planning. Jurnal Pembaharuan Hukum, FH UNISSULA, Vol. 6 No. 3, 2019.',
                        ],
                        [
                            'citation' => 'Membumikan Spirit Green Constitution dalam Praktik Pemerintahan di Indonesia, dalam Dinamika Hukum Lingkungan: Mengawal Spirit Konstitusi Hijau (2015).',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'dr-gunawan-st-mt',
                'match_name' => 'Gunawan',
                'name' => 'Dr. Gunawan, S.T., M.T.',
                'position' => 'Dosen & Peneliti Tenaga Listrik, Energi Terbarukan & Ilmu Material',
                'expertise' => 'Tenaga Listrik · Ilmu Material · Energi Terbarukan · Solid Oxide Fuel Cell (SOFC)',
                'email' => 'gunawan@unissula.ac.id',
                'photo' => '/images/team/dr-gunawan.webp',
                'biography' => 'Dosen dan peneliti Universitas Islam Sultan Agung (UNISSULA) Semarang dengan kepakaran di bidang Teknik Tenaga Listrik, Ilmu Material, Pembangkit Energi Listrik Terbarukan, Teknik Tegangan Tinggi, serta pengembangan Solid Oxide Fuel Cell (SOFC).',
                'sort_order' => 6,
                'is_active' => true,
                'cv_data' => [
                    'institution' => 'Universitas Islam Sultan Agung (UNISSULA), Semarang',
                    'nidn' => 'NIDN: 0607117101 · SINTA: 6650145 · Scopus: 57212047447',
                    'phone' => '08122860299',
                    'office_address' => 'Jl. Raya Kaligawe Km. 4, Semarang',
                    'google_scholar_url' => 'https://scholar.google.com/citations?user=N2YiDYMAAAAJ',
                    'sinta_url' => 'https://sinta.kemdiktisaintek.go.id/authors/profile/6650145',
                    'cv_pdf' => '/documents/cv-dr-gunawan.docx',
                    'summary' => "Doktor Teknik Mesin (UNDIP, 2024) serta Magister dan Sarjana Teknik Elektro (UGM & UNDIP) dengan fokus kepakaran pada Teknik Tenaga Listrik, Ilmu Material, Pembangkit Energi Listrik Terbarukan, dan Penyaluran Daya Listrik.\n\nAktif meneliti pengembangan sistem penyimpanan energi surya berbasis hidrogen, material perapat Solid Oxide Fuel Cell (SOFC) berbasis abu sekam padi (RHA), proteksi dan harmonisa jaringan distribusi, serta pengabdian elektrifikasi dan Smart City di Jawa Tengah.",
                    'skills' => [
                        'Teknik Tenaga Listrik',
                        'Ilmu Material',
                        'Energi Listrik Terbarukan',
                        'Solid Oxide Fuel Cell (SOFC)',
                        'Teknik Tegangan Tinggi',
                        'Penyaluran Daya Listrik',
                        'Proteksi & Harmonisa Jaringan',
                    ],
                    'core_capabilities' => [
                        [
                            'title' => 'Sistem Tenaga & Penyaluran Daya Listrik',
                            'description' => 'Perancangan kompensator jaringan transmisi, evaluasi harmonisa jaringan distribusi, perbaikan jatuh tegangan, serta koordinasi proteksi relai arus lebih (OCR/Recloser).',
                        ],
                        [
                            'title' => 'Energi Terbarukan & Teknologi Hidrogen / SOFC',
                            'description' => 'Pengembangan material perapat (seal) Solid Oxide Fuel Cell berbasis abu sekam padi (RHA), penyimpanan energi rooftop solar cell dalam bentuk hidrogen, dan studi kelayakan PLTMH.',
                        ],
                        [
                            'title' => 'Ilmu Material & Pengujian Isolasi Tegangan Tinggi',
                            'description' => 'Analisis ketahanan isolator gardu induk 150 kV, partial discharge, serta pengujian kelayakan tahanan isolasi transformator daya dan belitan stator generator.',
                        ],
                        [
                            'title' => 'Elektrifikasi Desa & Smart City',
                            'description' => 'Pemetaan PJU dan elektrifikasi wilayah perdesaan, audit keandalan instalasi listrik, serta pendampingan pengembangan Smart City.',
                        ],
                    ],
                    'education' => [
                        [
                            'degree' => 'Doktor (S3) — Teknik Mesin',
                            'period' => '2018 – 2024',
                            'institution' => 'Universitas Diponegoro (UNDIP), Semarang',
                            'field' => 'Pengembangan Perapat Solid Oxide Fuel Cell Berbasis RHA',
                        ],
                        [
                            'degree' => 'Magister (S2) — Teknik Elektro',
                            'period' => '2005 – 2007',
                            'institution' => 'Universitas Gadjah Mada (UGM), Yogyakarta',
                            'field' => 'Monitoring dan Evaluasi Harmonisa pada Jaringan Distribusi',
                        ],
                        [
                            'degree' => 'Sarjana (S1) — Teknik Elektro',
                            'period' => '1992 – 1999',
                            'institution' => 'Universitas Diponegoro (UNDIP), Semarang',
                            'field' => 'Perancangan Kompensator Pada Jaringan Transmisi',
                        ],
                    ],
                    'experience' => [
                        [
                            'role' => 'Dosen & Peneliti Teknik Elektro',
                            'period' => 'Aktif',
                            'organization' => 'Universitas Islam Sultan Agung (UNISSULA), Semarang',
                            'description' => 'Mengampu mata kuliah Dasar Teknik Elektro, Fisika Material, Teknologi Bahan Listrik, Pembangkit Energi Listrik Terbarukan, Teknik Tegangan Tinggi, dan Penyaluran Daya Listrik.',
                        ],
                        [
                            'role' => 'Ketua & Anggota Tim Peneliti Hibah Nasional',
                            'period' => '2011 – 2024',
                            'organization' => 'Kemendikbudristek / DIKTI & UNISSULA',
                            'description' => 'Memimpin dan berkolaborasi dalam riset Fundamental Reguler, PTUPT, Hibah Bersaing, dan Rusnas-Dikti di bidang energi hidrogen, SOFC, sistem tenaga listrik terdistribusi, dan ketahanan pangan.',
                        ],
                        [
                            'role' => 'Pelaksana Pengabdian Masyarakat & Konsultan Teknis',
                            'period' => '2009 – 2022',
                            'organization' => 'UNISSULA & Pemerintah Daerah di Jawa Tengah',
                            'description' => 'Pemetaan PJU & elektrifikasi desa, studi kelayakan PLTMH Air Terjun Kedung Kayang Magelang, keandalan instalasi listrik, serta pendampingan Smart City Kabupaten Kendal.',
                        ],
                    ],
                    'researches' => [
                        [
                            'year' => '2024',
                            'role' => 'Ketua Peneliti',
                            'title' => 'Konsep Teknologi Penyimpanan Produksi Energi Listrik Rooftop Solar Cell Dalam Bentuk Hidrogen',
                            'institution' => 'Fundamental Reguler (Kemendikbudristek)',
                        ],
                        [
                            'year' => '2021',
                            'role' => 'Peneliti',
                            'title' => 'Dampak Pembelajaran MBKM Terhadap Peningkatan Kemandirian dan Kreativitas Mahasiswa',
                            'institution' => 'Ditjen Diktiristek',
                        ],
                        [
                            'year' => '2019',
                            'role' => 'Ketua & Anggota Peneliti',
                            'title' => 'Pengembangan Sintesis dan Produksi Material Seal SOFC Berbasis Material Sekam Padi (RHA)',
                            'institution' => 'PTUPT & UNISSULA',
                        ],
                        [
                            'year' => '2018',
                            'role' => 'Anggota Peneliti',
                            'title' => 'Rancang Bangun Digital Traceability System pada Logistik Beras di Jawa Tengah',
                            'institution' => 'PTUPT',
                        ],
                        [
                            'year' => '2015–2016',
                            'role' => 'Ketua Peneliti',
                            'title' => 'Model Sistem Tenaga Listrik Terdistribusi di Jawa Tengah (Tahun 1 & 2)',
                            'institution' => 'Hibah Bersaing',
                        ],
                        [
                            'year' => '2013–2014',
                            'role' => 'Ketua Peneliti',
                            'title' => 'Uji Teknis dan Rancang Model Bisnis Sistem Penyiaran Digital Bergerak',
                            'institution' => 'Hibah Bersaing',
                        ],
                    ],
                    'publications' => [
                        [
                            'citation' => 'Gunawan, et al. (2026). Climate adaptive temperature correction for mitigating PV degradation in ASEAN climates. SINERGI, Vol. 30 No. 2, 647–656.',
                        ],
                        [
                            'citation' => 'Gunawan, et al. (2026). Modifikasi Coal Feeder dan Coal Thrower Unit #1 di PLTU Holtekamp 2 x 10 MW. Jurnal Elektrika, Vol. 18 No. 1.',
                        ],
                        [
                            'citation' => 'Gunawan, et al. (2025). Simulasi Penetrasi PLTS Atap Yayasan Tunas Manunggal Kapasitas 107 kWp ke Grid PLN 20 kV. Jurnal Elektrika, Vol. 17 No. 2.',
                        ],
                        [
                            'citation' => 'Gunawan, et al. (2024). Penurunan Ketahanan Isolator Gardu Induk 150 kV Semen Indonesia. AVITEC, Vol. 6 No. 1, 39–48.',
                        ],
                        [
                            'citation' => 'Gunawan, et al. (2023). Optimalisasi Kinerja Proteksi Recloser Jaringan Distribusi 20 kV Penyulang RDT03 Menggunakan Algoritma Particle Swarm Optimization. Elektrika, Vol. 15 No. 1, 11–22.',
                        ],
                        [
                            'citation' => 'Gunawan, et al. (2021). ICT-based collaborative framework for improving the performance of zakat management organisations in Indonesia. Journal of Islamic Accounting and Business Research, Vol. 12 Issue 6.',
                        ],
                        [
                            'citation' => 'Gunawan, et al. (2020). Rice Husk Ash Selection as Solid Oxide Fuel Cell Sealing Ceramic Material. International Journal of Emerging Trends in Engineering Research, Vol. 8 No. 8.',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'ir-suryani-alifah-mt-phd',
                'match_name' => 'Suryani Alifah',
                'name' => 'Ir. Suryani Alifah, M.T., PhD.',
                'position' => 'Dosen & Peneliti IoT, Kecerdasan Buatan, Blockchain & Sistem Komunikasi',
                'expertise' => 'Internet of Things (IoT) · Artificial Intelligence · Blockchain · Radio over Fiber System',
                'email' => 'suryani.alifah@unissula.ac.id',
                'photo' => '/images/team/ir-suryani-alifah.webp',
                'biography' => 'Wakil Dekan II Fakultas Teknologi Industri sekaligus dosen dan peneliti Magister Teknik Elektro UNISSULA Semarang, lulusan S1 dan S2 ITB serta PhD Universiti Teknologi Malaysia, dengan kepakaran di bidang Internet of Things, Artificial Intelligence, Blockchain, dan Radio over Fiber System.',
                'sort_order' => 7,
                'is_active' => true,
                'cv_data' => [
                    'institution' => 'Magister Teknik Elektro, Fakultas Teknologi Industri, Universitas Islam Sultan Agung (UNISSULA)',
                    'nidn' => 'NIDN: 0625036901 · SINTA: 275 · Scopus: 26665969200',
                    'phone' => '087765688395',
                    'office_address' => 'Jl. Raya Kaligawe Km. 4, Semarang',
                    'cv_pdf' => '/documents/cv-ir-suryani-alifah.pdf',
                    'summary' => "Doktor Teknik Elektro (Universiti Teknologi Malaysia, 2013) serta Sarjana dan Magister Teknik Elektro (ITB) dengan kepakaran utama di bidang Internet of Things (IoT), Artificial Intelligence, Blockchain, dan Radio over Fiber System.\n\nAktif memimpin berbagai riset hibah nasional dan internasional, perumusan peta jalan IPTEK serta rencana aksi daerah, memiliki 21 publikasi Scopus (H-Index 4), 10 publikasi Web of Science, serta 2 pengajuan paten. (Ringkasan profil; riwayat lengkap tersedia pada dokumen CV PDF.)",
                    'skills' => [
                        'Internet of Things (IoT)',
                        'Artificial Intelligence & Deep Learning',
                        'Blockchain Technology',
                        'Radio over Fiber System',
                        'Smart System & Telemetri',
                        'Perumusan Peta Jalan IPTEK',
                    ],
                    'core_capabilities' => [
                        [
                            'title' => 'Internet of Things (IoT) & Smart Monitoring',
                            'description' => 'Perancangan sistem pemantauan kualitas air akuakultur, logistik digital berbasis IoT, serta manajemen sumber daya air cerdas.',
                        ],
                        [
                            'title' => 'Artificial Intelligence & Efisiensi Energi',
                            'description' => 'Pengembangan model prediksi energi surya, manajemen energi berbasis AI untuk produksi green hydrogen, dan optimasi jaringan IoT.',
                        ],
                        [
                            'title' => 'Blockchain & Tata Kelola Digital',
                            'description' => 'Inovasi sistem supply chain finance dan corporate governance berbasis teknologi blockchain untuk penguatan akses modal UKM.',
                        ],
                        [
                            'title' => 'Kebijakan Publik & Peta Jalan IPTEK Daerah',
                            'description' => 'Penyusunan Rencana Induk, Peta Jalan, dan Rencana Aksi Pemajuan IPTEK daerah serta pengembangan masterplan Smart Province & Smart Campus.',
                        ],
                    ],
                    'education' => [
                        [
                            'degree' => 'Doktor (S3) — Teknik Elektro (Teknik Telekomunikasi)',
                            'period' => '2008 – 2013',
                            'institution' => 'Universiti Teknologi Malaysia (UTM)',
                            'field' => 'Radio over Fiber & Optical Transmitter Linearization',
                        ],
                        [
                            'degree' => 'Magister (S2) — Teknik Elektro (Teknologi Informasi)',
                            'period' => '2005 – 2007',
                            'institution' => 'Institut Teknologi Bandung (ITB)',
                            'field' => 'Teknologi Informasi',
                        ],
                        [
                            'degree' => 'Sarjana (S1) — Teknik Elektro (Elektronika & Instrumentasi)',
                            'period' => '1987 – 1993',
                            'institution' => 'Institut Teknologi Bandung (ITB)',
                            'field' => 'Elektronika dan Instrumentasi',
                        ],
                    ],
                    'experience' => [
                        [
                            'role' => 'Wakil Dekan II Bidang Umum dan Keuangan',
                            'period' => '2026 – Sekarang',
                            'organization' => 'Fakultas Teknologi Industri, UNISSULA Semarang',
                            'description' => 'Memimpin pengelolaan sumber daya, tata kelola umum, dan keuangan Fakultas Teknologi Industri UNISSULA.',
                        ],
                        [
                            'role' => 'Dosen S1 Teknik Elektro, Teknik Informatika & Magister Teknik Elektro',
                            'period' => '2001 – Sekarang',
                            'organization' => 'Universitas Islam Sultan Agung (UNISSULA), Semarang',
                            'description' => "• Kepala UPT Sistem Informasi UNISSULA (2018–2022) & Sekretaris Prodi Magister Teknik Elektro (2017–2018).\n• Kepala Lembaga Penelitian dan Pengabdian Masyarakat / LPPM UNISSULA (2013–2015).",
                        ],
                        [
                            'role' => 'Research Assistant & Software Developer',
                            'period' => '2006 – 2021',
                            'organization' => 'Centre for Optoelectronics Technology UTM & Java Competence Centre ITB',
                            'description' => 'Melaksanakan penelitian sistem optoelektronik dan Radio over Fiber di UTM Malaysia serta pengembangan perangkat lunak di ITB.',
                        ],
                    ],
                    'researches' => [
                        [
                            'year' => '2026',
                            'role' => 'Peneliti',
                            'title' => 'Model Sistem Supply Chain Finance Berbasis Teknologi Blockchain dan Artificial Intelligence untuk Meningkatkan Akses Modal UKM di Jawa Tengah',
                            'institution' => 'Hibah KemendiktiSaintek',
                        ],
                        [
                            'year' => '2025',
                            'role' => 'Peneliti',
                            'title' => 'Model Adaptif Manajemen Energi dan Efisiensi pada Sistem Produksi Green Hydrogen Berbasis Artificial Intelligence',
                            'institution' => 'Hibah KemendiktiSaintek',
                        ],
                        [
                            'year' => '2023–2024',
                            'role' => 'Anggota Peneliti',
                            'title' => 'Konsep Teknologi Penyimpanan Produksi Energi Listrik Rooftop Solar Cell Dalam Bentuk Hidrogen',
                            'institution' => 'Hibah KemendikbudRistek',
                        ],
                        [
                            'year' => '2023',
                            'role' => 'Ketua Peneliti',
                            'title' => 'Pengembangan Sistem Monitoring dan Prediksi Energy Harvesting & Consumption Pada Jaringan IoT Menggunakan Deep Learning',
                            'institution' => 'UNISSULA',
                        ],
                        [
                            'year' => '2022–2023',
                            'role' => 'Anggota Peneliti',
                            'title' => 'Model Inovasi Corporate Governance Berbasis Teknologi Blockchain untuk Menurunkan Risiko Kredit Pada UKM di Jawa Tengah',
                            'institution' => 'Hibah KemendikbudRistek',
                        ],
                    ],
                    'publication_metrics' => [
                        [
                            'source' => 'Scopus',
                            'documents' => '21',
                            'citations' => '—',
                            'h_index' => '4',
                            'notes' => 'Scopus ID: 26665969200 (8 paper Q2/Q3)',
                        ],
                        [
                            'source' => 'Web of Science (WOS)',
                            'documents' => '10',
                            'citations' => '—',
                            'h_index' => '1',
                            'notes' => 'WOS ID: ACE-9322-2022',
                        ],
                        [
                            'source' => 'SINTA',
                            'documents' => 'ID: 275',
                            'citations' => '—',
                            'h_index' => '—',
                            'notes' => 'SINTA Score Overall: 803 · 2 Patent Filing',
                        ],
                    ],
                    'publications' => [
                        [
                            'citation' => 'Alifah, S., et al. (2026). Long-Term Prediction of Solar Irradiance on the Surface of Java Island Using Ensemble Learning. Komputika: Jurnal Sistem Komputer, 15(1).',
                        ],
                        [
                            'citation' => 'Alifah, S., et al. (2023). Corporate Governance Innovation Framework to Reduce Credit Risk in MSMEs Using Blockchain Technology. Cogent Business & Management, 10(3). (Scopus Q2).',
                        ],
                        [
                            'citation' => 'Alifah, S., et al. (2023). Valve control system on a venturi to control FiO2 a portable ventilator with fuzzy logic method based on microcontroller. IAES International Journal of Artificial Intelligence, 12(4). (Scopus Q2).',
                        ],
                        [
                            'citation' => 'Alifah, S., et al. (2021). ICT-based collaborative framework for improving the performance of zakat management organisations in Indonesia. Journal of Islamic Accounting and Business Research, 12(6). (Scopus Q2).',
                        ],
                        [
                            'citation' => 'Alifah, S., et al. (2020). Real-time water quality monitoring of aquaculture pond using wireless sensor network and internet of things. Journal of Theoretical and Applied Information Technology, 98(22). (Scopus Q3).',
                        ],
                    ],
                ],
            ],
        ];

        foreach ($experts as $data) {
            $matchName = $data['match_name'];
            unset($data['match_name']);

            $existing = TeamMember::query()
                ->where('slug', $data['slug'])
                ->orWhere('name', 'like', "%{$matchName}%")
                ->first();

            if ($existing) {
                $updateData = [
                    'name' => $data['name'],
                    'member_type' => 'expert',
                    'position' => $data['position'],
                    'expertise' => $data['expertise'],
                    'email' => $data['email'],
                    'biography' => $data['biography'],
                    'is_active' => true,
                    'cv_data' => $data['cv_data'],
                ];

                if (!empty($data['photo'])) {
                    $updateData['photo'] = $data['photo'];
                }

                $existing->update($updateData);
            } else {
                TeamMember::create(array_merge($data, [
                    'member_type' => 'expert',
                ]));
            }
        }
    }
}
