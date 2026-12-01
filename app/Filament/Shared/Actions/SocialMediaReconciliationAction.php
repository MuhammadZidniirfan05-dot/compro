<?php

namespace App\Filament\Shared\Actions;

use App\Models\SiteSetting;
use App\Models\User;
use App\Services\SocialMedia\SocialMediaPublicationReconciliationService;
use DomainException;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Throwable;

class SocialMediaReconciliationAction
{
    private const PREVIEW_EXPIRATION_MINUTES = 10;

    /**
     * Membuat action rekonsiliasi.
     */
    public static function make(): Action
    {
        return Action::make('reconcileSocialPublication')

            ->label('Rekonsiliasi Publikasi')

            ->icon('heroicon-o-magnifying-glass-circle')

            ->color('warning')

            ->authorize(
                fn (Model $record): bool =>
                    self::canAccess($record)
            )

            ->visible(
                fn (Model $record): bool =>
                    self::canAccess($record)
                    && self::hasUncertainPublication($record)
            )

            ->modalHeading(
                'Rekonsiliasi Publikasi Media Sosial'
            )

            ->modalDescription(
                'Periksa Post ID terlebih dahulu. Setelah posting ditemukan, buka tautan posting, tinjau gambar dan caption, kemudian berikan konfirmasi. Tidak ada pengiriman ulang ke Meta.'
            )

            ->schema([

                Select::make('platform')
                    ->label('Platform')
                    ->options(
                        fn (Model $record): array =>
                            self::platformOptions($record)
                    )
                    ->required()
                    ->native(false),

                TextInput::make('post_id')
                    ->label('External Post ID')
                    ->required()
                    ->maxLength(100)
                    ->helperText(
                        'Facebook menggunakan Page Post ID dengan format PAGEID_POSTID. Instagram menggunakan Media ID numerik.'
                    ),

                Checkbox::make('confirmed')
                    ->label(
                        'Saya telah meninjau posting, gambar, caption, dan memastikan posting tersebut merupakan hasil distribusi konten ini.'
                    )
                    ->default(false),

            ])

            ->extraModalFooterActions(
                fn (Action $action): array => [

                    $action->makeModalSubmitAction(
                        'previewSocialPublication',
                        arguments: [
                            'preview' => true,
                        ]
                    )
                        ->label('Periksa Post ID')
                        ->color('gray')
                        ->icon(
                            'heroicon-o-magnifying-glass'
                        ),

                ]
            )

            ->modalSubmitActionLabel(
                'Konfirmasi Published'
            )

            ->modalCancelActionLabel('Batal')

            ->action(
                function (
                    Action $action,
                    Model $record,
                    array $data,
                    array $arguments
                ): void {

                    $user = Filament::auth()->user();

                    abort_unless(
                        $user instanceof User,
                        403
                    );

                    Gate::forUser($user)->authorize(
                        'update',
                        $record
                    );

                    Gate::forUser($user)->authorize(
                        'viewAny',
                        SiteSetting::class
                    );

                    abort_if(
                        config(
                            'social_media.publishing.enabled',
                            false
                        ),
                        403,
                        'Nonaktifkan publikasi otomatis terlebih dahulu.'
                    );

                    $validated = Validator::make(
                        $data,
                        [
                            'platform' => [
                                'required',
                                'string',
                                'in:facebook,instagram',
                            ],

                            'post_id' => [
                                'required',
                                'string',
                                'max:100',
                            ],
                        ]
                    )->validate();

                    $platform = $validated['platform'];

                    $postId = trim(
                        $validated['post_id']
                    );

                    $sessionKey = self::previewKey(
                        $user,
                        $record
                    );

                    $isPreview =
                        ($arguments['preview'] ?? false)
                            === true;

                    $halt = false;

                    try {

                        $service = app(
                            SocialMediaPublicationReconciliationService::class
                        );

                        if ($isPreview) {

                            // Hapus hasil pemeriksaan sebelumnya.

                            session()->forget(
                                $sessionKey
                            );

                            // Hanya membaca data Meta.

                            $candidate = $service->preview(
                                $record,
                                $platform,
                                $postId,
                                $user
                            );

                            // Tautan diperlukan untuk
                            // pemeriksaan visual administrator.

                            if (blank(
                                $candidate['permalink'] ?? null
                            )) {

                                throw new DomainException(
                                    'Permalink belum tersedia. Posting belum dapat dikonfirmasi melalui modal ini.'
                                );

                            }

                            // Simpan bukti pemeriksaan
                            // pada session server.
                            //
                            // Access Token tidak disimpan.

                            session()->put(
                                $sessionKey,
                                [

                                    'platform' => $platform,

                                    'post_id' => $postId,

                                    'candidate_hash' =>
                                        self::candidateHash(
                                            $candidate
                                        ),

                                    'expires_at' =>
                                        now()->addMinutes(
                                            self::PREVIEW_EXPIRATION_MINUTES
                                        )->timestamp,

                                ]
                            );

                            Notification::make()

                                ->title(
                                    'Kandidat posting ditemukan'
                                )

                                ->body(
                                    'Post ID: '
                                    . $candidate['post_id']
                                    . ' | Waktu terbit: '
                                    . $candidate['published_at']
                                    . '. Identitas, caption, dan waktu publikasi sesuai. Tinjau posting sebelum mengonfirmasi.'
                                )

                                ->success()

                                ->persistent()

                                ->actions([

                                    Action::make(
                                        'openVerifiedSocialPost'
                                    )
                                        ->label(
                                            'Tinjau Postingan'
                                        )
                                        ->button()
                                        ->url(
                                            $candidate['permalink'],
                                            shouldOpenInNewTab: true
                                        ),

                                ])

                                ->send();

                            // Pertahankan modal agar
                            // administrator dapat mengonfirmasi.

                            $halt = true;

                        } else {

                            // Konfirmasi eksplisit diperlukan.

                            if (! in_array(
                                $data['confirmed'] ?? false,
                                [true, 1, '1'],
                                true
                            )) {

                                throw new DomainException(
                                    'Centang persetujuan setelah meninjau posting.'
                                );

                            }

                            // Ambil bukti pemeriksaan server.
                            // Bukti hanya dapat digunakan sekali.

                            $previous = session()->pull(
                                $sessionKey
                            );

                            if (
                                ! is_array($previous)

                                || ($previous['platform'] ?? null)
                                    !== $platform

                                || ($previous['post_id'] ?? null)
                                    !== $postId

                                || (int) (
                                    $previous['expires_at'] ?? 0
                                ) <= now()->timestamp
                            ) {

                                throw new DomainException(
                                    'Periksa Post ID terlebih dahulu. Hasil pemeriksaan mungkin telah berubah atau kedaluwarsa.'
                                );

                            }

                            // Periksa kembali bahwa kandidat
                            // masih sama dengan hasil preview.

                            $candidate = $service->preview(
                                $record,
                                $platform,
                                $postId,
                                $user
                            );

                            if (! hash_equals(
                                (string) $previous[
                                    'candidate_hash'
                                ],
                                self::candidateHash(
                                    $candidate
                                )
                            )) {

                                throw new DomainException(
                                    'Informasi posting berubah. Lakukan pemeriksaan ulang.'
                                );

                            }

                            // Service melakukan validasi ulang
                            // sebelum transaksi penyimpanan.

                            $result = $service->reconcile(
                                $record,
                                $platform,
                                $postId,
                                $user
                            );

                            Notification::make()
                                ->title(
                                    'Rekonsiliasi berhasil'
                                )
                                ->body(
                                    $result['message']
                                )
                                ->success()
                                ->send();

                        }

                    } catch (DomainException $exception) {

                        Notification::make()
                            ->title(
                                'Rekonsiliasi belum dapat dilakukan'
                            )
                            ->body(
                                $exception->getMessage()
                            )
                            ->warning()
                            ->send();

                        $halt = true;

                    } catch (Throwable $exception) {

                        // Jangan menampilkan exception
                        // mentah dari Meta API.

                        Notification::make()
                            ->title(
                                'Pemeriksaan belum berhasil'
                            )
                            ->body(
                                'Periksa koneksi akun, validitas token, konfigurasi database, dan Post ID. Periksa riwayat sebelum mencoba kembali.'
                            )
                            ->danger()
                            ->send();

                        $halt = true;

                    }

                    if ($halt) {

                        $action->halt();

                    }
                }
            );
    }

    /**
     * Memeriksa hak akses administrator.
     */
    public static function canAccess(
        Model $record
    ): bool {

        $user = Filament::auth()->user();

        return $user instanceof User

            && ! config(
                'social_media.publishing.enabled',
                false
            )

            && Gate::forUser($user)->allows(
                'update',
                $record
            )

            && Gate::forUser($user)->allows(
                'viewAny',
                SiteSetting::class
            );
    }

    /**
     * Memeriksa apakah tersedia distribusi
     * berstatus uncertain.
     */
    public static function hasUncertainPublication(
        Model $record
    ): bool {

        return $record
            ->socialMediaPublications
            ->contains(
                fn ($publication): bool =>
                    $publication->status === 'uncertain'
            );
    }

    /**
     * Hanya menampilkan platform uncertain.
     */
    private static function platformOptions(
        Model $record
    ): array {

        $options = [];

        $publications = $record
            ->socialMediaPublications()
            ->where('status', 'uncertain')
            ->with('account:id,platform')
            ->get();

        foreach ($publications as $publication) {

            $platform =
                $publication->account?->platform;

            if (
                ! in_array(
                    $platform,
                    ['facebook', 'instagram'],
                    true
                )
            ) {
                continue;
            }

            $options[$platform] =
                ucfirst($platform);

        }

        return $options;
    }

    /**
     * Membuat identitas hasil pemeriksaan
     * berdasarkan administrator dan sumber konten.
     */
    private static function previewKey(
        User $user,
        Model $record
    ): string {

        return 'batani_social_reconciliation_'
            . hash(
                'sha256',
                implode('|', [
                    $user->getKey(),
                    get_class($record),
                    $record->getKey(),
                ])
            );
    }

    /**
     * Mengikat persetujuan terhadap
     * kandidat posting yang sudah diperiksa.
     */
    private static function candidateHash(
        array $candidate
    ): string {

        return hash(
            'sha256',

            json_encode(
                [
                    'platform' =>
                        $candidate['platform'],

                    'account_id' =>
                        $candidate['account_id'],

                    'post_id' =>
                        $candidate['post_id'],

                    'caption' =>
                        $candidate['caption'],

                    'published_at' =>
                        $candidate['published_at'],

                    'permalink' =>
                        $candidate['permalink'],
                ],

                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            )
        );
    }
}
