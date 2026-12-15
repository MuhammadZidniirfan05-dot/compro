<?php

namespace App\Filament\Pages;

use App\Models\CompanyValue;
use App\Models\SiteSetting;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use UnitEnum;

class ManageCompanyValues extends Page
{
    protected string $view = 'filament.pages.manage-company-page';

    protected static ?string $title = 'Nilai Perusahaan';

    protected static ?string $navigationLabel = 'Nilai Perusahaan';

    protected static string|UnitEnum|null $navigationGroup = 'Tentang Kami';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'nilai-perusahaan';

    protected ?string $subheading = 'Kelola seluruh nilai dan prinsip perusahaan BATANI dalam satu halaman.';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User
            && Gate::forUser($user)->allows('viewAny', CompanyValue::class);
    }

    public function mount(): void
    {
        $values = CompanyValue::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (CompanyValue $item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'icon' => $item->icon,
                'description' => $item->description,
                'is_active' => (bool) $item->is_active,
            ])
            ->all();

        $image = SiteSetting::query()
            ->where('key', 'company_values_image')
            ->value('value');

        $this->form->fill([
            'featured_image' => $image,
            'values' => $values ?: [[
                'id' => null,
                'title' => '',
                'icon' => '',
                'description' => '',
                'is_active' => true,
            ]],
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Gambar Utama Nilai Perusahaan')
                    ->description('Foto banner yang tampil di bagian Nilai Perusahaan pada website.')
                    ->schema([
                        FileUpload::make('featured_image')
                            ->label('Gambar Utama')
                            ->image()
                            ->disk('public')
                            ->directory('company-values')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->imageEditor()
                            ->preventFilePathTampering(
                                true,
                                function (string $file): bool {
                                    $saved = SiteSetting::query()
                                        ->where('key', 'company_values_image')
                                        ->value('value');

                                    if (is_string($saved) && $saved !== '' && $file === $saved) {
                                        return true;
                                    }

                                    return ! str_contains($file, '..')
                                        && str_starts_with($file, 'company-values/')
                                        && Storage::disk('public')->exists($file);
                                }
                            )
                            ->helperText('Otomatis dikonversi ke WebP. Maksimal 5 MB.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Nilai Perusahaan')
                    ->description('Tambah, ubah, atau atur urutan nilai perusahaan BATANI.')
                    ->schema([
                        Repeater::make('values')
                            ->label('Nilai Perusahaan')
                            ->addActionLabel('Tambah Nilai Perusahaan')
                            ->reorderable()
                            ->collapsible()
                            ->defaultItems(1)
                            ->schema([
                                Hidden::make('id'),

                                TextInput::make('title')
                                    ->label('Nama Nilai Perusahaan')
                                    ->required()
                                    ->maxLength(255)
                                    ->placeholder('Contoh: BRILLIANCE – Keunggulan Pengetahuan'),

                                TextInput::make('icon')
                                    ->label('Label / Nama Ikon')
                                    ->maxLength(255)
                                    ->placeholder('Contoh: Keunggulan'),

                                Textarea::make('description')
                                    ->label('Deskripsi Nilai Perusahaan')
                                    ->required()
                                    ->rows(3)
                                    ->columnSpanFull(),

                                Toggle::make('is_active')
                                    ->label('Status Aktif')
                                    ->default(true),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $items = $state['values'] ?? [];
        $featuredImage = $state['featured_image'] ?? null;

        DB::transaction(function () use ($items, $featuredImage): void {
            SiteSetting::query()->updateOrCreate(
                ['key' => 'company_values_image'],
                [
                    'value' => filled($featuredImage) ? $featuredImage : null,
                    'group' => 'company',
                    'type' => 'image',
                    'label' => 'Gambar Utama Nilai Perusahaan',
                ]
            );
            $keptIds = [];

            foreach (array_values($items) as $index => $item) {
                $title = trim((string) ($item['title'] ?? ''));
                $description = trim((string) ($item['description'] ?? ''));

                if ($title === '' && $description === '') {
                    continue;
                }

                $id = $item['id'] ?? null;
                $record = $id ? CompanyValue::query()->find($id) : null;

                $baseSlug = Str::slug($title) ?: 'nilai-perusahaan';
                $slug = $baseSlug;
                $suffix = 1;
                while (
                    CompanyValue::query()
                        ->where('slug', $slug)
                        ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                        ->exists()
                ) {
                    $slug = "{$baseSlug}-{$suffix}";
                    $suffix++;
                }

                $payload = [
                    'title' => $title,
                    'slug' => $slug,
                    'icon' => filled($item['icon'] ?? null) ? trim((string) $item['icon']) : null,
                    'description' => $description,
                    'sort_order' => $index + 1,
                    'is_active' => (bool) ($item['is_active'] ?? true),
                ];

                if ($record) {
                    $record->update($payload);
                } else {
                    $record = CompanyValue::query()->create($payload);
                }

                $keptIds[] = $record->id;
            }

            if (empty($keptIds)) {
                CompanyValue::query()->delete();
            } else {
                CompanyValue::query()->whereNotIn('id', $keptIds)->delete();
            }
        });

        $this->mount();

        Notification::make()
            ->title('Nilai Perusahaan berhasil disimpan.')
            ->body('Perubahan langsung tayang di website.')
            ->success()
            ->send();
    }
}
