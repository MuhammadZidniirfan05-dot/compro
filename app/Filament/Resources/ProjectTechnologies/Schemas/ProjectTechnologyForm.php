<?php

namespace App\Filament\Resources\ProjectTechnologies\Schemas;

use App\Models\ProjectTechnology;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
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

class ProjectTechnologyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                // 1. INFORMASI UTAMA

                Section::make('Informasi Utama')
                    ->description(
                        'Identitas dan deskripsi proyek teknologi.'
                    )
                    ->schema([

                        TextInput::make('title')
                            ->label('Nama Proyek Teknologi')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(
                                function (
                                    Get $get,
                                    Set $set,
                                    ?string $state,
                                    ?string $old,
                                    string $operation
                                ): void {
                                    if (
                                        $operation === 'create'
                                        && (
                                            blank($get('slug'))
                                            || $get('slug') === Str::slug($old ?? '')
                                        )
                                    ) {
                                        $set(
                                            'slug',
                                            Str::slug($state ?? '')
                                        );
                                    }
                                }
                            ),

                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(ignoreRecord: true)
                            ->helperText(
                                'Gunakan huruf kecil, angka, dan tanda hubung.'
                            ),

                        Textarea::make('excerpt')
                            ->label('Ringkasan Proyek')
                            ->rows(3)
                            ->maxLength(1000)
                            ->columnSpanFull(),

                        RichEditor::make('description')
                            ->label('Deskripsi Inovasi')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory(
                                'project-technologies/content'
                            )
                            ->fileAttachmentsVisibility('public')
                            ->columnSpanFull(),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // 2. INFORMASI IMPLEMENTASI

                Section::make('Informasi Implementasi')
                    ->description(
                        'Informasi mitra dan lokasi penerapan teknologi.'
                    )
                    ->schema([

                        TextInput::make('client')
                            ->label('Klien / Mitra / Instansi')
                            ->maxLength(255),

                        TextInput::make('location')
                            ->label('Lokasi Implementasi')
                            ->maxLength(255),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // 3. SPESIFIKASI TEKNOLOGI

                Section::make('Spesifikasi Teknologi')
                    ->description(
                        'Komponen, perangkat, dan teknologi yang digunakan.'
                    )
                    ->schema([

                        TagsInput::make('technologies')
                            ->label('Teknologi yang Digunakan')
                            ->placeholder('Tambahkan teknologi')
                            ->helperText(
                                'Contoh: ESP32, Arduino, IoT, MQTT, Sensor.'
                            )
                            ->columnSpanFull(),

                        RichEditor::make('specifications')
                            ->label('Spesifikasi Teknis')
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory(
                                'project-technologies/specifications'
                            )
                            ->fileAttachmentsVisibility('public')
                            ->columnSpanFull(),

                    ])
                    ->columnSpanFull(),

                // 4. DOKUMENTASI PROYEK

                Section::make('Dokumentasi Proyek')
                    ->description(
                        'Gambar, galeri, dan tautan dokumentasi teknologi.'
                    )
                    ->schema([

                        FileUpload::make('thumbnail')
                            ->label('Gambar Utama')
                            ->image()
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                            ])
                            ->disk('public')
                            ->directory(
                                'project-technologies/thumbnails'
                            )
                            ->visibility('public')
                            ->imageEditor()
                            ->maxSize(5120),

                        FileUpload::make('gallery')
                            ->label('Galeri Dokumentasi')
                            ->image()
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                            ])
                            ->disk('public')
                            ->directory(
                                'project-technologies/gallery'
                            )
                            ->visibility('public')
                            ->multiple()
                            ->reorderable()
                            ->maxFiles(10)
                            ->maxSize(5120),

                        TextInput::make('video_url')
                            ->label('URL Video Dokumentasi')
                            ->url()
                            ->rules(['url:http,https'])
                            ->maxLength(2048)
                            ->placeholder('https://www.youtube.com/...')
                            ->helperText(
                                'Masukkan tautan video dokumentasi proyek.'
                            ),

                        TextInput::make('project_url')
                            ->label('URL Proyek')
                            ->url()
                            ->rules(['url:http,https'])
                            ->maxLength(2048)
                            ->placeholder('https://...'),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // 5. WAKTU DAN STATUS PENGEMBANGAN

                Section::make('Waktu dan Status Pengembangan')
                    ->description(
                        'Periode pelaksanaan dan perkembangan teknologi.'
                    )
                    ->schema([

                        DatePicker::make('started_at')
                            ->label('Tanggal Mulai')
                            ->requiredWith('completed_at')
                            ->displayFormat('d/m/Y')
                            ->native(false),

                        DatePicker::make('completed_at')
                            ->label('Tanggal Selesai')
                            ->afterOrEqual('started_at')
                            ->displayFormat('d/m/Y')
                            ->native(false),

                        Select::make('development_status')
                            ->label('Status Pengembangan')
                            ->options(
                                ProjectTechnology::DEVELOPMENT_STATUSES
                            )
                            ->default('concept')
                            ->required()
                            ->native(false)
                            ->columnSpanFull(),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // 6. PENGATURAN PUBLIKASI

                Section::make('Pengaturan Publikasi')
                    ->description(
                        'Mengatur penayangan proyek pada website publik.'
                    )
                    ->schema([

                        Select::make('status')
                            ->label('Status Publikasi')
                            ->options(
                                ProjectTechnology::PUBLICATION_STATUSES
                            )
                            ->default('draft')
                            ->required()
                            ->native(false),

                        DateTimePicker::make('published_at')
                            ->label('Tanggal dan Waktu Publikasi')
                            ->native(false)
                            ->seconds(false)
                            ->helperText(
                                'Kosongkan untuk langsung tayang ketika status Published.'
                            ),

                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                // 7. SEARCH ENGINE OPTIMIZATION

                Section::make('Search Engine Optimization')
                    ->description(
                        'Metadata untuk mendukung visibilitas mesin pencari.'
                    )
                    ->schema([

                        TextInput::make('seo_title')
                            ->label('SEO Title')
                            ->maxLength(70)
                            ->helperText(
                                'Disarankan sekitar 50–60 karakter.'
                            )
                            ->columnSpanFull(),

                        Textarea::make('seo_description')
                            ->label('SEO Description')
                            ->rows(3)
                            ->maxLength(320)
                            ->helperText(
                                'Disarankan sekitar 150–160 karakter.'
                            )
                            ->columnSpanFull(),

                    ])
                    ->collapsible()
                    ->columnSpanFull(),

            ]);
    }
}
