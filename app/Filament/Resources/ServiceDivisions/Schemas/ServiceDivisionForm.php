<?php

namespace App\Filament\Resources\ServiceDivisions\Schemas;

use App\Models\ServiceDivision;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ServiceDivisionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Divisi Layanan')
                ->description('Kelola judul, ringkasan, dan foto divisi layanan pada halaman Layanan.')
                ->schema([
                    TextInput::make('name')
                        ->label('Nama Divisi')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state): void {
                            $currentSlug = $get('slug') ?? '';

                            if (blank($currentSlug) || $currentSlug === Str::slug($old ?? '')) {
                                $set('slug', Str::slug($state ?? ''));
                            }
                        })
                        ->columnSpanFull(),

                    TextInput::make('slug')
                        ->label('Slug URL')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->dehydrateStateUsing(fn (?string $state): string => Str::slug($state ?? ''))
                        ->helperText('Digunakan sebagai ID section dan URL anchor halaman layanan.'),

                    TextInput::make('code')
                        ->label('Kode Divisi')
                        ->required()
                        ->maxLength(10)
                        ->default('01')
                        ->placeholder('01'),

                    TextInput::make('short_label')
                        ->label('Label Singkat')
                        ->required()
                        ->maxLength(100)
                        ->placeholder('Contoh: TI & Keamanan'),

                    Textarea::make('summary')
                        ->label('Ringkasan Divisi')
                        ->rows(3)
                        ->columnSpanFull()
                        ->helperText('Deskripsi singkat di bawah judul divisi.'),

                    FileUpload::make('image')
                        ->label('Foto Section Divisi')
                        ->image()
                        ->disk('public')
                        ->directory('services')
                        ->visibility('public')
                        ->maxSize(5120)
                        ->imageEditor()
                        ->helperText('Otomatis dikonversi ke WebP. Kosongkan untuk menggunakan foto bawaan.')
                        ->columnSpanFull(),
                ])
                ->columns(3),

            Section::make('Daftar Layanan')
                ->description('Tambah, ubah, atau urutkan item layanan di dalam divisi ini.')
                ->schema([
                    Repeater::make('services')
                        ->label('Item Layanan')
                        ->schema([
                            TextInput::make('title')
                                ->label('Judul Layanan')
                                ->required()
                                ->maxLength(255),

                            Textarea::make('description')
                                ->label('Deskripsi Layanan')
                                ->required()
                                ->rows(3),
                        ])
                        ->addActionLabel('Tambah Layanan')
                        ->reorderable()
                        ->collapsible()
                        ->defaultItems(1)
                        ->minItems(1)
                        ->columnSpanFull(),
                ]),

            Section::make('Pengaturan Tampilan')
                ->description('Pilih gaya layout section dan urutan tampil di website.')
                ->schema([
                    Select::make('layout_variant')
                        ->label('Gaya Tampilan Section')
                        ->options(ServiceDivision::LAYOUT_VARIANTS)
                        ->default('overlap-right')
                        ->required()
                        ->native(false),

                    TextInput::make('sort_order')
                        ->label('Urutan Tampilan')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(0)
                        ->required(),

                    TagsInput::make('highlights')
                        ->label('Tag Sorotan (Opsional)')
                        ->placeholder('Tambah tag lalu Enter')
                        ->helperText('Ditampilkan sebagai pil sorotan pada layout Foto Kiri / Showcase.')
                        ->columnSpanFull(),

                    Toggle::make('is_active')
                        ->label('Tampilkan di Website')
                        ->default(true),
                ])
                ->columns(2),
        ]);
    }
}
