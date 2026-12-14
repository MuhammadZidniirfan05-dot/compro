<?php

namespace App\Filament\Shared\Schemas;

use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Services\SocialMedia\CaptionGeneratorService;
use App\Services\SocialMedia\HybridCaptionService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Livewire\Component;
use Throwable;

class SocialMediaPublishingForm
{
    /**
     * Membuat section publikasi media sosial.
     */
    public static function make(
        string $modelClass
    ): Section {

        self::validateModelClass($modelClass);

        return Section::make('Publikasi Media Sosial')

            ->description(
                'Publikasikan konten website ke Facebook dan Instagram BATANI.'
            )

            ->schema([

                // 1. PLATFORM PUBLIKASI

                Toggle::make('social_facebook_enabled')
                    ->label('Publikasikan ke Facebook')
                    ->helperText(
                        'Distribusikan konten ke Facebook Page BATANI.'
                    )
                    ->default(
                        fn (string $operation): bool =>
                            $operation === 'create'
                    )
                    ->live()
                    ->saved(false)
                    ->afterStateUpdated(
                        fn (Set $set) =>
                            $set('social_approved', false)
                    ),

                Toggle::make('social_instagram_enabled')
                    ->label('Publikasikan ke Instagram')
                    ->helperText(
                        'Distribusikan konten ke Instagram BATANI.'
                    )
                    ->default(
                        fn (string $operation): bool =>
                            $operation === 'create'
                    )
                    ->live()
                    ->saved(false)
                    ->afterStateUpdated(
                        fn (Set $set) =>
                            $set('social_approved', false)
                    ),

                // 2. PENGATURAN CAPTION GENERATOR

                Select::make('social_caption_tone')
                    ->label('Gaya Bahasa Caption')
                    ->options(
                        CaptionGeneratorService::TONES
                    )
                    ->default('professional')
                    ->native(false)
                    ->saved(false)
                    ->visible(
                        fn (Get $get): bool =>
                            self::hasSelectedPlatform($get)
                    )
                    ->columnSpanFull(),

                Checkbox::make('social_allow_external_ai')
                    ->label(
                        'Izinkan pemrosesan konten menggunakan Gemini AI'
                    )
                    ->helperText(
                        'Aktifkan hanya untuk informasi yang boleh dipublikasikan dan tidak bersifat rahasia.'
                    )
                    ->default(false)
                    ->live()
                    ->saved(false)
                    ->visible(
                        fn (Get $get): bool =>
                            self::hasSelectedPlatform($get)
                    )
                    ->columnSpanFull(),

                // 3. GENERATE CAPTION

                Actions::make([

                    Action::make('generateAiCaption')
                        ->label('Generate Caption AI')
                        ->icon('heroicon-o-sparkles')
                        ->color('primary')
                        ->disabled(
                            fn (Get $schemaGet): bool =>
                                ! $schemaGet(
                                    'social_allow_external_ai'
                                )
                        )
                        ->requiresConfirmation()
                        ->modalHeading(
                            'Generate Caption Facebook dan Instagram'
                        )
                        ->modalDescription(
                            'Informasi publikasi akan diproses oleh Gemini. Caption sebelumnya akan diganti apabila generasi berhasil.'
                        )
                        ->modalSubmitActionLabel(
                            'Generate Caption'
                        )
                        ->action(
                            function (
                                Get $schemaGet,
                                Set $schemaSet,
                                ?Model $record
                            ) use ($modelClass): void {

                                self::generateCaptions(
                                    $modelClass,
                                    $schemaGet,
                                    $schemaSet,
                                    $record,
                                    true
                                );
                            }
                        ),

                    Action::make('generateTemplateCaption')
                        ->label('Generate Template')
                        ->icon('heroicon-o-document-text')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->modalHeading(
                            'Generate Caption Template'
                        )
                        ->modalDescription(
                            'Caption akan dibuat menggunakan template PHP tanpa API dan menggantikan caption sebelumnya.'
                        )
                        ->action(
                            function (
                                Get $schemaGet,
                                Set $schemaSet,
                                ?Model $record
                            ) use ($modelClass): void {

                                self::generateCaptions(
                                    $modelClass,
                                    $schemaGet,
                                    $schemaSet,
                                    $record,
                                    false
                                );
                            }
                        ),

                ])
                    ->visible(
                        fn (Get $get): bool =>
                            self::hasSelectedPlatform($get)
                    )
                    ->columnSpanFull(),

                // 4. INFORMASI GENERATOR

                TextInput::make('social_caption_provider')
                    ->label('Sumber Caption')
                    ->default('Manual')
                    ->disabled()
                    ->saved(false)
                    ->visible(
                        fn (Get $get): bool =>
                            self::hasSelectedPlatform($get)
                    )
                    ->columnSpanFull(),

                // 5. CAPTION FACEBOOK

                Textarea::make('social_facebook_caption')
                    ->label('Caption Facebook')
                    ->placeholder(
                        'Caption Facebook akan muncul di sini.'
                    )
                    ->helperText(
                        'Caption dapat ditinjau dan diedit sebelum publikasi.'
                    )
                    ->rows(10)
                    ->autosize()
                    ->maxLength(4000)
                    ->saved(false)
                    ->live(onBlur: true)
                    ->visible(
                        fn (Get $get): bool =>
                            (bool) $get(
                                'social_facebook_enabled'
                            )
                    )
                    ->afterStateUpdated(
                        function (Set $set): void {

                            $set(
                                'social_approved',
                                false
                            );

                            $set(
                                'social_caption_provider',
                                'Diedit Manual'
                            );
                        }
                    )
                    ->columnSpanFull(),

                // 6. CAPTION INSTAGRAM

                Textarea::make('social_instagram_caption')
                    ->label('Caption Instagram')
                    ->placeholder(
                        'Caption Instagram akan muncul di sini.'
                    )
                    ->helperText(
                        'Gunakan caption yang ringkas, relevan, dan komunikatif.'
                    )
                    ->rows(10)
                    ->autosize()
                    ->maxLength(2200)
                    ->saved(false)
                    ->live(onBlur: true)
                    ->visible(
                        fn (Get $get): bool =>
                            (bool) $get(
                                'social_instagram_enabled'
                            )
                    )
                    ->afterStateUpdated(
                        function (Set $set): void {

                            $set(
                                'social_approved',
                                false
                            );

                            $set(
                                'social_caption_provider',
                                'Diedit Manual'
                            );
                        }
                    )
                    ->columnSpanFull(),

                // 7. PERSETUJUAN PUBLIKASI

                Checkbox::make('social_approved')
                    ->label(
                        'Saya telah meninjau dan menyetujui caption untuk dipublikasikan.'
                    )
                    ->helperText(
                        'Berikan persetujuan setelah seluruh informasi publikasi dan caption selesai diisi.'
                    )
                    ->default(false)
                    ->live()
                    ->saved(false)
                    ->afterStateUpdated(
                        function (
                            Component $livewire
                        ): void {

                            $livewire
                                ->captureSocialMediaReview();

                        }
                    )
                    ->visible(
                        fn (Get $get): bool =>
                            self::hasSelectedPlatform($get)
                    )
                    ->columnSpanFull(),

            ])

            ->columns(2)
            ->collapsible()
            ->columnSpanFull();
    }

    /**
     * Memastikan Model termasuk empat pilar publikasi.
     */
    private static function validateModelClass(
        string $modelClass
    ): void {

        if (! in_array(
            $modelClass,
            [
                News::class,
                Publication::class,
                ItProject::class,
                ProjectTechnology::class,
            ],
            true
        )) {

            throw new InvalidArgumentException(
                'Model publikasi tidak didukung.'
            );

        }
    }

    /**
     * Memeriksa platform yang dipilih.
     */
    private static function hasSelectedPlatform(
        Get $get
    ): bool {

        return (bool) $get('social_facebook_enabled')
            || (bool) $get('social_instagram_enabled');
    }

    /**
     * Membuat Model sementara dari data Form.
     */
    private static function buildContentModel(
        string $modelClass,
        Get $get
    ): News|Publication|ItProject|ProjectTechnology {

        self::validateModelClass($modelClass);

        $data = [

            'title' => $get('title'),

            'slug' => $get('slug'),

        ];

        $fields = match ($modelClass) {

            News::class => [
                'excerpt',
                'content',
            ],

            Publication::class => [
                'abstract',
                'content',
                'authors',
            ],

            ItProject::class => [
                'excerpt',
                'description',
                'technologies',
            ],

            ProjectTechnology::class => [
                'excerpt',
                'description',
                'specifications',
                'technologies',
                'development_status',
            ],

        };

        foreach ($fields as $field) {

            $data[$field] = $get($field);

        }

        $rules = [

            'title' => [
                'required',
                'string',
                'max:255',
            ],

            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            ],

        ];

        foreach ($fields as $field) {

            $rules[$field] = match ($field) {

                'technologies' => [
                    'nullable',
                    'array',
                    'max:100',
                ],

                'development_status' => [
                    'nullable',
                    'string',
                    'in:concept,research,prototype,testing,implementation,completed',
                ],

                'authors' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                default => [
                    'nullable',
                    'string',
                    'max:200000',
                ],

            };
        }

        if (in_array('technologies', $fields, true)) {

            $rules['technologies.*'] = [
                'string',
                'max:255',
            ];

        }

        $validated = Validator::make(
            $data,
            $rules
        )->validate();

        $content = new $modelClass();

        $content->fill($validated);

        return $content;
    }

    /**
     * Menghasilkan caption Facebook dan Instagram.
     */
    private static function generateCaptions(
        string $modelClass,
        Get $get,
        Set $set,
        ?Model $record,
        bool $useAi
    ): void {

        $user = Filament::auth()->user();

        abort_unless($user, 403);

        // Memastikan administrator memiliki akses.

        if ($record !== null) {

            abort_unless(
                $record instanceof $modelClass,
                403
            );

            Gate::forUser($user)->authorize(
                'update',
                $record
            );

        } else {

            Gate::forUser($user)->authorize(
                'create',
                $modelClass
            );

        }

        // Memastikan platform telah dipilih.

        if (! self::hasSelectedPlatform($get)) {

            Notification::make()
                ->title('Pilih platform publikasi')
                ->warning()
                ->send();

            return;
        }

        // Persetujuan pemrosesan data oleh AI.

        $allowExternalProcessing = (bool) $get(
            'social_allow_external_ai'
        );

        if ($useAi && ! $allowExternalProcessing) {

            Notification::make()
                ->title('Persetujuan AI diperlukan')
                ->body(
                    'Aktifkan izin pemrosesan konten sebelum menggunakan Gemini.'
                )
                ->warning()
                ->send();

            return;
        }

        $tone = $get('social_caption_tone')
            ?: 'professional';

        try {

            $content = self::buildContentModel(
                $modelClass,
                $get
            );

            // Memastikan sumber caption tersedia.

            if (
                blank($content->getSocialMediaSummary())
                && blank($content->getSocialMediaContent())
            ) {

                Notification::make()
                    ->title(
                        'Ringkasan atau deskripsi belum diisi'
                    )
                    ->body(
                        'Lengkapi informasi publikasi agar caption dapat dibuat secara relevan.'
                    )
                    ->warning()
                    ->send();

                return;
            }

            // Memanggil Hybrid Caption Service.

            $result = app(
                HybridCaptionService::class
            )->generate(
                content: $content,
                tone: $tone,
                useAi: $useAi,
                allowExternalProcessing:
                    $allowExternalProcessing,
                requestedBy: (int) $user->getAuthIdentifier()
            );

            // Mengisi caption Facebook.

            if ($get('social_facebook_enabled')) {

                $set(
                    'social_facebook_caption',
                    $result['facebook']['caption']
                );

            }

            // Mengisi caption Instagram.

            if ($get('social_instagram_enabled')) {

                $set(
                    'social_instagram_caption',
                    $result['instagram']['caption']
                );

            }

            // Menampilkan sumber caption.

            $provider = $result['provider'] === 'gemini'
                ? 'Gemini AI'
                : 'Template PHP';

            $set(
                'social_caption_provider',
                $provider
            );

            // Caption baru harus ditinjau kembali.

            $set(
                'social_approved',
                false
            );

            $notification = Notification::make()
                ->title('Caption berhasil dibuat')
                ->body($result['message']);

            if ($result['is_fallback']) {

                $notification->warning();

            } else {

                $notification->success();

            }

            $notification->send();

        } catch (Throwable $exception) {

            Notification::make()
                ->title('Caption belum berhasil dibuat')
                ->body(
                    'Periksa judul, ringkasan, deskripsi, dan konfigurasi generator.'
                )
                ->danger()
                ->send();

        }
    }
}
