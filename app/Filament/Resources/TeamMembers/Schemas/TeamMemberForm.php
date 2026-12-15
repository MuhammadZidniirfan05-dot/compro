<?php

namespace App\Filament\Resources\TeamMembers\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class TeamMemberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            // ==========================================
            // INFORMASI PERSONEL
            // ==========================================

            Section::make('Informasi Personel')
                ->description('Identitas dan jabatan personel BATANI.')
                ->schema([

                    TextInput::make('name')
                        ->label('Nama Lengkap')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(
                            function (
                                Get $get,
                                Set $set,
                                ?string $old,
                                ?string $state
                            ): void {
                                $currentSlug = $get('slug') ?? '';

                                if (
                                    blank($currentSlug) ||
                                    $currentSlug === Str::slug($old ?? '')
                                ) {
                                    $set(
                                        'slug',
                                        Str::slug($state ?? '')
                                    );
                                }
                            }
                        ),

                    TextInput::make('slug')
                        ->label('Slug URL')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(
                            fn (?string $state): string =>
                                Str::slug($state ?? '')
                        )
                        ->helperText(
                            'Slug profil dibuat otomatis berdasarkan nama personel.'
                        ),

                    Select::make('member_type')
                        ->label('Jenis Personel')
                        ->options([
                            'executive_director' => 'Direktur Eksekutif',
                            'expert' => 'Tim Ahli',
                        ])
                        ->required()
                        ->native(false)
                        ->live(),

                    TextInput::make('position')
                        ->label('Jabatan')
                        ->required()
                        ->maxLength(255)
                        ->placeholder('Contoh: Direktur Eksekutif'),

                    TextInput::make('expertise')
                        ->label('Bidang Keahlian')
                        ->maxLength(255)
                        ->placeholder('Contoh: Perencanaan Wilayah dan Kota')
                        ->helperText(
                            'Ditampilkan sebagai subjudul keahlian di bawah nama personel.'
                        ),

                ])
                ->columns(2),

            // ==========================================
            // PROFIL DAN BIOGRAFI
            // ==========================================

            Section::make('Profil Personel')
                ->description('Informasi profil dan riwayat profesional.')
                ->schema([

                    FileUpload::make('photo')
                        ->label('Foto Personel')
                        ->image()
                        ->disk('public')
                        ->directory('team-members')
                        ->visibility('public')
                        ->maxSize(5120)
                        ->imageEditor()
                        ->helperText(
                            'Format JPG, PNG, atau WebP. Maksimal 5 MB.'
                        )
                        ->columnSpanFull(),

                    RichEditor::make('biography')
                        ->label('Biografi')
                        ->columnSpanFull()
                        ->helperText(
                            'Masukkan riwayat pendidikan, pengalaman, dan profil profesional personel.'
                        ),

                ]),

            // ==========================================
            // CURRICULUM VITAE (CV LENGKAP TIM AHLI)
            // ==========================================

            Section::make('Curriculum Vitae (CV Lengkap)')
                ->description('Data lengkap untuk halaman CV detail saat pengunjung mengklik Selengkapnya.')
                ->collapsed()
                ->visible(
                    fn (Get $get): bool =>
                        $get('member_type') === 'expert'
                )
                ->schema([

                    TextInput::make('cv_data.institution')
                        ->label('Institusi / Afiliasi')
                        ->maxLength(255)
                        ->placeholder('Contoh: Fakultas Teknologi Industri UNISSULA'),

                    TextInput::make('cv_data.nidn')
                        ->label('NIDN / ID Peneliti')
                        ->maxLength(100)
                        ->placeholder('Contoh: NIDN: 0626019302 · SINTA: 6770599'),

                    TextInput::make('cv_data.phone')
                        ->label('Telepon / Mobile (CV)')
                        ->maxLength(50)
                        ->placeholder('Contoh: +61 421 656 250'),

                    TextInput::make('cv_data.google_scholar_url')
                        ->label('URL Google Scholar')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://scholar.google.com/...'),

                    TextInput::make('cv_data.sinta_url')
                        ->label('URL SINTA')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://sinta.kemdiktisaintek.go.id/...'),

                    TextInput::make('cv_data.pddikti_url')
                        ->label('URL PDDIKTI')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://pddikti.kemdiktisaintek.go.id/...'),

                    TextInput::make('cv_data.orcid_url')
                        ->label('URL ORCID')
                        ->url()
                        ->maxLength(500)
                        ->placeholder('https://orcid.org/...'),

                    TextInput::make('cv_data.office_address')
                        ->label('Alamat Kantor / Korespondensi')
                        ->maxLength(500)
                        ->columnSpanFull(),

                    FileUpload::make('cv_data.cv_pdf')
                        ->label('Dokumen CV Lengkap (PDF)')
                        ->disk('public')
                        ->directory('team-members/cv')
                        ->visibility('public')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(10240)
                        ->helperText('Opsional: Unggah file CV lengkap dalam format PDF (maks. 10 MB) untuk tombol unduh di halaman CV.')
                        ->columnSpanFull(),

                    Textarea::make('cv_data.summary')
                        ->label('Ringkasan Kualifikasi & Kepakaran')
                        ->rows(4)
                        ->columnSpanFull(),

                    TagsInput::make('cv_data.skills')
                        ->label('Bidang Kepakaran Utama')
                        ->placeholder('Ketik lalu tekan Enter')
                        ->columnSpanFull(),

                    Repeater::make('cv_data.education')
                        ->label('Riwayat Pendidikan Tinggi')
                        ->addActionLabel('Tambah Pendidikan')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('degree')
                                ->label('Jenjang / Gelar')
                                ->placeholder('Contoh: Doktor (S3)')
                                ->required(),
                            TextInput::make('period')
                                ->label('Tahun / Periode')
                                ->placeholder('Contoh: 2019 – 2025'),
                            TextInput::make('institution')
                                ->label('Perguruan Tinggi')
                                ->required(),
                            TextInput::make('field')
                                ->label('Program Studi / Fokus Riset'),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),

                    Repeater::make('cv_data.experience')
                        ->label('Pengalaman Akademik & Profesional')
                        ->addActionLabel('Tambah Pengalaman')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('role')
                                ->label('Jabatan / Peran')
                                ->required(),
                            TextInput::make('period')
                                ->label('Periode')
                                ->placeholder('Contoh: 2022 – Sekarang'),
                            TextInput::make('organization')
                                ->label('Instansi / Organisasi')
                                ->columnSpanFull(),
                            Textarea::make('description')
                                ->label('Deskripsi Tugas & Kontribusi')
                                ->rows(2)
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),

                    Repeater::make('cv_data.researches')
                        ->label('Pengalaman Penelitian & Kajian Terapan')
                        ->addActionLabel('Tambah Penelitian')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('year')
                                ->label('Tahun')
                                ->placeholder('2025'),
                            TextInput::make('role')
                                ->label('Peran')
                                ->placeholder('Ketua Peneliti / Anggota'),
                            TextInput::make('title')
                                ->label('Judul Penelitian / Kajian')
                                ->required()
                                ->columnSpanFull(),
                            TextInput::make('institution')
                                ->label('Skema / Institusi')
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),

                    Repeater::make('cv_data.core_capabilities')
                        ->label('Kompetensi Inti / Bidang Kepakaran Detail')
                        ->addActionLabel('Tambah Kompetensi')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('title')
                                ->label('Judul Kompetensi')
                                ->required(),
                            Textarea::make('description')
                                ->label('Uraian Kompetensi')
                                ->rows(2),
                        ])
                        ->columnSpanFull(),

                    Repeater::make('cv_data.publication_metrics')
                        ->label('Ringkasan Metrik Publikasi (Scopus / Scholar / SINTA)')
                        ->addActionLabel('Tambah Metrik')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0)
                        ->schema([
                            TextInput::make('source')
                                ->label('Basis Data Indeksasi')
                                ->placeholder('Scopus / Google Scholar / SINTA')
                                ->required(),
                            TextInput::make('documents')
                                ->label('Jumlah Dokumen')
                                ->placeholder('5'),
                            TextInput::make('citations')
                                ->label('Total Sitasi')
                                ->placeholder('51'),
                            TextInput::make('h_index')
                                ->label('H-Index')
                                ->placeholder('4'),
                            TextInput::make('notes')
                                ->label('Keterangan Tambahan')
                                ->placeholder('i10-Index: 3')
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),

                    Repeater::make('cv_data.publications')
                        ->label('Daftar Publikasi Ilmiah Pilihan')
                        ->addActionLabel('Tambah Publikasi')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(0)
                        ->schema([
                            Textarea::make('citation')
                                ->label('Sitasi / Judul Publikasi')
                                ->rows(2)
                                ->required(),
                        ])
                        ->columnSpanFull(),

                ])
                ->columns(2),

            // ==========================================
            // INFORMASI KONTAK
            // ==========================================

            Section::make('Informasi Kontak')
                ->schema([

                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->maxLength(255)
                        ->placeholder('nama@example.com'),

                    TextInput::make('linkedin_url')
                        ->label('LinkedIn')
                        ->url()
                        ->maxLength(255)
                        ->placeholder('https://linkedin.com/in/...'),

                ])
                ->columns(2)
                ->collapsible(),

            // ==========================================
            // PENGATURAN TAMPILAN
            // ==========================================

            Section::make('Pengaturan Tampilan')
                ->schema([

                    TextInput::make('sort_order')
                        ->label('Urutan Tampilan')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),

                    \Filament\Forms\Components\Toggle::make('is_active')
                        ->label('Status Aktif')
                        ->default(true)
                        ->helperText(
                            'Personel aktif akan ditampilkan pada website publik.'
                        ),

                ])
                ->columns(2),

        ]);
    }
}
