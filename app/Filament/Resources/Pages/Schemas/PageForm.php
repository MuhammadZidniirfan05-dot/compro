<?php

namespace App\Filament\Resources\Pages\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([

            // ==========================================
            // INFORMASI HALAMAN
            // ==========================================

            Section::make('Informasi Halaman')
                ->description('Identitas dan informasi dasar halaman perusahaan.')
                ->schema([

                    Select::make('page_key')
                        ->label('Jenis Halaman')
                        ->options([
                            'about' => 'Tentang Kami',
                            'vision-mission' => 'Visi dan Misi',
                            'company-goals' => 'Tujuan Perusahaan',
                        ])
                        ->required()
                        ->live()
                        ->native(false)
                        ->unique(ignoreRecord: true)
                        ->helperText(
                            'Pilih jenis halaman yang akan dikelola.'
                        ),

                    TextInput::make('title')
                        ->label('Judul Halaman')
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
                            'Alamat URL halaman. Dibuat otomatis berdasarkan judul.'
                        )
                        ->columnSpanFull(),

                    Textarea::make('excerpt')
                        ->label('Ringkasan Halaman')
                        ->rows(3)
                        ->maxLength(1000)
                        ->columnSpanFull()
                        ->helperText(
                            'Deskripsi singkat yang mewakili isi halaman.'
                        ),

                ])
                ->columns(2),

            // ==========================================
            // KONTEN HALAMAN
            // ==========================================

            Section::make('Konten Halaman')
                ->description('Kelola isi informasi perusahaan.')
                ->schema([

                    Textarea::make('vision_text')
                        ->label('1. Visi Perusahaan')
                        ->rows(4)
                        ->required(fn (Get $get): bool => $get('page_key') === 'vision-mission')
                        ->visible(fn (Get $get): bool => $get('page_key') === 'vision-mission')
                        ->helperText('Teks Visi ini akan tampil pada kartu Visi tanpa mengubah desain halaman.')
                        ->columnSpanFull(),

                    Repeater::make('mission_items')
                        ->label('2. Misi Perusahaan')
                        ->visible(fn (Get $get): bool => $get('page_key') === 'vision-mission')
                        ->addActionLabel('Tambah Misi')
                        ->reorderable()
                        ->defaultItems(1)
                        ->minItems(1)
                        ->schema([
                            TextInput::make('title')
                                ->label('Judul Singkat Misi')
                                ->required()
                                ->maxLength(120),

                            Select::make('icon')
                                ->label('Ikon Kartu')
                                ->options([
                                    'experts' => 'Tenaga Ahli / SDM',
                                    'infra' => 'Infrastruktur / Riset',
                                    'data' => 'Data & Grafik',
                                ])
                                ->default('experts')
                                ->native(false),

                            Textarea::make('description')
                                ->label('Uraian Misi')
                                ->rows(3)
                                ->required()
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),

                    Repeater::make('goal_items')
                        ->label('Daftar Tujuan Perusahaan')
                        ->visible(fn (Get $get): bool => $get('page_key') === 'company-goals')
                        ->addActionLabel('Tambah Tujuan')
                        ->reorderable()
                        ->defaultItems(1)
                        ->minItems(1)
                        ->schema([
                            TextInput::make('tag')
                                ->label('Label Singkat / Tag')
                                ->placeholder('Contoh: Hilirisasi')
                                ->required()
                                ->maxLength(40),

                            TextInput::make('title')
                                ->label('Judul Tujuan')
                                ->required()
                                ->maxLength(120),

                            Textarea::make('description')
                                ->label('Uraian Tujuan')
                                ->rows(3)
                                ->required()
                                ->columnSpanFull(),
                        ])
                        ->columns(2)
                        ->columnSpanFull(),

                    RichEditor::make('content')
                        ->label('Isi Halaman')
                        ->required(fn (Get $get): bool => ! in_array($get('page_key'), ['vision-mission', 'company-goals'], true))
                        ->visible(fn (Get $get): bool => ! in_array($get('page_key'), ['vision-mission', 'company-goals'], true))
                        ->columnSpanFull(),

                    FileUpload::make('featured_image')
                        ->label('Gambar Utama')
                        ->image()
                        ->disk('public')
                        ->directory('pages')
                        ->visibility('public')
                        ->maxSize(5120)
                        ->imageEditor()
                        ->helperText(
                            'Format JPG, PNG, atau WebP. Maksimal 5 MB.'
                        )
                        ->columnSpanFull(),

                ]),

            // ==========================================
            // PENGATURAN PUBLIKASI
            // ==========================================

            Section::make('Pengaturan Publikasi')
                ->description('Atur status dan jadwal penayangan halaman.')
                ->schema([

                    Select::make('status')
                        ->label('Status Halaman')
                        ->options([
                            'draft' => 'Draft',
                            'published' => 'Published',
                        ])
                        ->default('draft')
                        ->required()
                        ->native(false),

                    DateTimePicker::make('published_at')
                        ->label('Jadwal Tayang di Website')
                        ->native(false)
                        ->seconds(false)
                        ->displayFormat('d/m/Y H:i')
                        ->default(null)
                        ->helperText(
                            'Kosongkan untuk publikasi langsung. Isi tanggal mendatang untuk menjadwalkan publikasi.'
                        ),

                ])
                ->columns(2),

            // ==========================================
            // SEO
            // ==========================================

            Section::make('Optimasi Mesin Pencari (SEO)')
                ->description('Pengaturan metadata halaman.')
                ->schema([

                    TextInput::make('seo_title')
                        ->label('SEO Title')
                        ->maxLength(255),

                    Textarea::make('seo_description')
                        ->label('SEO Description')
                        ->rows(3)
                        ->maxLength(320)
                        ->columnSpanFull(),

                ])
                ->columns(2)
                ->collapsible()
                ->collapsed(),

        ]);
    }

    /**
     * Mengubah JSON/HTML terstruktur menjadi field form admin (Visi & Misi / Tujuan Perusahaan).
     */
    public static function unpackStructuredPageData(array $data): array
    {
        $pageKey = $data['page_key'] ?? null;

        if ($pageKey === 'company-goals') {
            $raw = trim((string) ($data['content'] ?? ''));
            $decoded = json_decode($raw, true);

            if (is_array($decoded) && isset($decoded['goals']) && is_array($decoded['goals'])) {
                $data['goal_items'] = array_values(array_map(
                    fn ($item): array => [
                        'tag' => (string) ($item['tag'] ?? ''),
                        'title' => (string) ($item['title'] ?? ''),
                        'description' => (string) ($item['description'] ?? ''),
                    ],
                    $decoded['goals']
                ));

                return $data;
            }

            $goals = [];
            if ($raw !== '' && preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $raw, $matches)) {
                foreach ($matches[1] as $idx => $li) {
                    $title = '';
                    $desc = trim(html_entity_decode(strip_tags($li), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if (preg_match('/<strong[^>]*>(.*?)<\/strong>\s*:?\s*(.*)$/is', $li, $parts)) {
                        $title = rtrim(trim(html_entity_decode(strip_tags($parts[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')), ':');
                        $desc = trim(html_entity_decode(strip_tags($parts[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    }
                    $goals[] = [
                        'tag' => 'Sasaran ' . ($idx + 1),
                        'title' => $title ?: 'Tujuan ' . ($idx + 1),
                        'description' => $desc,
                    ];
                }
            }

            $data['goal_items'] = $goals ?: [['tag' => '', 'title' => '', 'description' => '']];

            return $data;
        }

        if ($pageKey !== 'vision-mission') {
            return $data;
        }

        $raw = trim((string) ($data['content'] ?? ''));
        $decoded = json_decode($raw, true);

        if (is_array($decoded) && (isset($decoded['vision']) || isset($decoded['missions']))) {
            $data['vision_text'] = (string) ($decoded['vision'] ?? '');
            $data['mission_items'] = array_values(array_map(
                fn ($item): array => [
                    'title' => (string) ($item['title'] ?? ''),
                    'icon' => (string) ($item['icon'] ?? 'experts'),
                    'description' => (string) ($item['description'] ?? ''),
                ],
                is_array($decoded['missions'] ?? null) ? $decoded['missions'] : []
            ));

            return $data;
        }

        // Fallback parsing jika data sebelumnya disimpan sebagai HTML.
        $vision = '';
        $missions = [];
        if ($raw !== '') {
            if (preg_match('/<p[^>]*>(.*?)<\/p>/is', $raw, $m)) {
                $vision = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            if (preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $raw, $matches)) {
                $icons = ['experts', 'infra', 'data'];
                foreach ($matches[1] as $idx => $li) {
                    $title = '';
                    $desc = trim(html_entity_decode(strip_tags($li), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    if (preg_match('/<strong[^>]*>(.*?)<\/strong>\s*:?\s*(.*)$/is', $li, $parts)) {
                        $title = rtrim(trim(html_entity_decode(strip_tags($parts[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')), ':');
                        $desc = trim(html_entity_decode(strip_tags($parts[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                    }
                    $missions[] = [
                        'title' => $title ?: 'Misi ' . ($idx + 1),
                        'icon' => $icons[$idx % count($icons)],
                        'description' => $desc,
                    ];
                }
            }
        }

        $data['vision_text'] = $vision;
        $data['mission_items'] = $missions ?: [['title' => '', 'icon' => 'experts', 'description' => '']];

        return $data;
    }

    /**
     * Mengemas field terstruktur (Visi & Misi / Tujuan Perusahaan) menjadi JSON di kolom content.
     */
    public static function packStructuredPageData(array $data): array
    {
        $pageKey = $data['page_key'] ?? null;

        if ($pageKey === 'company-goals') {
            $goals = [];
            foreach (($data['goal_items'] ?? []) as $idx => $item) {
                $title = trim((string) ($item['title'] ?? ''));
                $desc = trim((string) ($item['description'] ?? ''));
                $tag = trim((string) ($item['tag'] ?? ''));
                if ($title === '' && $desc === '') {
                    continue;
                }
                $goals[] = [
                    'code' => (string) ($idx + 1),
                    'tag' => $tag ?: ('Sasaran ' . ($idx + 1)),
                    'title' => $title ?: ('Tujuan ' . ($idx + 1)),
                    'description' => $desc,
                ];
            }

            $data['content'] = json_encode([
                'goals' => $goals,
            ], JSON_UNESCAPED_UNICODE);

            unset($data['vision_text'], $data['mission_items'], $data['goal_items']);

            return $data;
        }

        if ($pageKey !== 'vision-mission') {
            unset($data['vision_text'], $data['mission_items'], $data['goal_items']);
            return $data;
        }

        $missions = [];
        foreach (($data['mission_items'] ?? []) as $idx => $item) {
            $desc = trim((string) ($item['description'] ?? ''));
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '' && $desc === '') {
                continue;
            }
            $missions[] = [
                'code' => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
                'icon' => (string) ($item['icon'] ?? 'experts'),
                'title' => $title ?: ('Misi ' . ($idx + 1)),
                'description' => $desc,
            ];
        }

        $data['content'] = json_encode([
            'vision' => trim((string) ($data['vision_text'] ?? '')),
            'missions' => $missions,
        ], JSON_UNESCAPED_UNICODE);

        unset($data['vision_text'], $data['mission_items'], $data['goal_items']);

        return $data;
    }
}
