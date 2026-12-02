<?php

namespace App\Filament\Shared\Tables;

use App\Filament\Shared\Actions\SocialMediaReconciliationAction;
use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;
use App\Models\User;
use App\Services\SocialMedia\SocialMediaPublicationRecoveryService;
use DomainException;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Throwable;

class SocialMediaStatusColumns
{
    private const STATUS_LABELS = [
        'not_configured' => 'Belum Diatur',
        'draft' => 'Draft',
        'scheduled' => 'Terjadwal',
        'queued' => 'Antrean',
        'publishing' => 'Mengirim',
        'published' => 'Terbit',
        'failed' => 'Gagal',
        'uncertain' => 'Perlu Verifikasi',
        'cancelled' => 'Dibatalkan',
    ];

    private const STATUS_COLORS = [
        'not_configured' => 'gray',
        'draft' => 'gray',
        'scheduled' => 'warning',
        'queued' => 'info',
        'publishing' => 'primary',
        'published' => 'success',
        'failed' => 'danger',
        'uncertain' => 'warning',
        'cancelled' => 'gray',
    ];

    /**
     * Menambahkan indikator dan pengelolaan
     * distribusi pada tabel CMS.
     */
    public static function configure(
        Table $table
    ): Table {

        // Eager loading tanpa Access Token
        // dan caption publikasi.

        $table->modifyQueryUsing(
            fn (Builder $query): Builder =>
                $query->with([

                    'socialMediaPublications:id,publishable_type,publishable_id,social_media_account_id,status,last_error_code',

                    'socialMediaPublications.account:id,platform',

                ])
        );

        // Menyesuaikan indikator website
        // yang sudah tersedia.

        $websiteColumn =
            $table->getColumns()['status'] ?? null;

        if ($websiteColumn instanceof TextColumn) {

            $websiteColumn

                ->label('Website')

                ->badge()

                ->formatStateUsing(
                    fn (Model $record): string =>
                        self::websiteLabel($record)
                )

                ->color(
                    fn (Model $record): string =>
                        self::websiteColor($record)
                );

        }

        // Menambahkan kolom tanpa menghapus
        // konfigurasi tabel sebelumnya.

        return $table->pushColumns([

            self::platformColumn(
                'facebook',
                'Facebook'
            ),

            self::platformColumn(
                'instagram',
                'Instagram'
            ),

            self::managementColumn(),

            self::reconciliationColumn(),

        ]);
    }

    /**
     * Membuat indikator distribusi setiap platform.
     */
    private static function platformColumn(
        string $platform,
        string $label
    ): TextColumn {

        return TextColumn::make(
            'social_' . $platform . '_status'
        )

            ->label($label)

            ->state(
                fn (Model $record): string =>
                    self::resolveStatus(
                        $record,
                        $platform
                    )
            )

            ->badge()

            ->formatStateUsing(
                fn (string $state): string =>
                    self::STATUS_LABELS[$state]
                        ?? 'Tidak Diketahui'
            )

            ->color(
                fn (string $state): string =>
                    self::STATUS_COLORS[$state]
                        ?? 'gray'
            )

            ->icon(
                fn (string $state): string =>
                    match ($state) {

                        'published' =>
                            'heroicon-o-check-circle',

                        'scheduled' =>
                            'heroicon-o-clock',

                        'queued' =>
                            'heroicon-o-queue-list',

                        'publishing' =>
                            'heroicon-o-arrow-path',

                        'failed' =>
                            'heroicon-o-x-circle',

                        'uncertain' =>
                            'heroicon-o-exclamation-triangle',

                        'cancelled' =>
                            'heroicon-o-minus-circle',

                        'draft' =>
                            'heroicon-o-document-text',

                        default =>
                            'heroicon-o-minus-circle',

                    }
            )

            ->tooltip(
                'Klik untuk melihat riwayat distribusi '
                    . $label
            )

            ->action(
                self::historyAction(
                    $platform,
                    $label
                )
            )

            ->toggleable();
    }

    /**
     * Action untuk membuka riwayat distribusi.
     */
    private static function historyAction(
        string $platform,
        string $label
    ): Action {

        return Action::make(
            'socialHistory_' . $platform
        )

            ->label(
                'Riwayat ' . $label
            )

            ->authorize('view')

            ->modalHeading(
                'Riwayat Publikasi ' . $label
            )

            ->modalContent(
                function (
                    Model $record
                ) use ($platform): View {

                    $user =
                        self::authenticatedUser();

                    Gate::forUser($user)->authorize(
                        'view',
                        $record
                    );

                    $history = app(
                        SocialMediaPublicationRecoveryService::class
                    )->history(
                        $record,
                        $platform,
                        $user
                    );

                    return view(
                        'filament.shared.social-media-publication-history',
                        [
                            'history' => $history,
                        ]
                    );
                }
            )

            ->modalSubmitAction(false)

            ->modalCancelActionLabel('Tutup')

            ->slideOver();
    }

    /**
     * Membuat kolom pengelolaan distribusi.
     */
    private static function managementColumn(): TextColumn
    {
        return TextColumn::make(
            'social_distribution_management'
        )

            ->label('Distribusi')

            ->state(
                fn (): string => 'Kelola'
            )

            ->color('primary')

            ->icon('heroicon-o-cog-6-tooth')

            ->tooltip(
                'Kelola pembatalan dan persiapan pengiriman ulang.'
            )

            ->action(
                self::managementAction()
            )

            ->toggleable();
    }

    /**
     * Action pembatalan dan persiapan retry.
     */
    private static function managementAction(): Action
    {
        return Action::make(
            'manageSocialDistribution'
        )

            ->label('Kelola Distribusi')

            ->authorize('update')

            ->modalHeading(
                'Kelola Distribusi Media Sosial'
            )

            ->modalDescription(
                'Pilih platform dan tindakan. Sistem tidak akan langsung mengirim postingan ke Meta.'
            )

            ->schema([

                Select::make('platform')

                    ->label('Platform')

                    ->options(
                        SocialMediaAccount::PLATFORMS
                    )

                    ->required()

                    ->native(false),

                Select::make('operation')

                    ->label('Tindakan')

                    ->options([

                        'prepare_retry' =>
                            'Siapkan Pengiriman Ulang',

                        'cancel' =>
                            'Batalkan Distribusi',

                    ])

                    ->required()

                    ->native(false)

                    ->helperText(
                        'Pengiriman ulang hanya dapat disiapkan untuk kegagalan yang aman. Status Perlu Verifikasi harus diselesaikan melalui rekonsiliasi.'
                    ),

            ])

            ->modalSubmitActionLabel(
                'Terapkan Tindakan'
            )

            ->action(
                function (
                    Model $record,
                    array $data
                ): void {

                    $user =
                        self::authenticatedUser();

                    Gate::forUser($user)->authorize(
                        'update',
                        $record
                    );

                    $validated = Validator::make(
                        $data,
                        [

                            'platform' => [
                                'required',
                                'string',
                                'in:facebook,instagram',
                            ],

                            'operation' => [
                                'required',
                                'string',
                                'in:prepare_retry,cancel',
                            ],

                        ]
                    )->validate();

                    try {

                        $message = app(
                            SocialMediaPublicationRecoveryService::class
                        )->manage(

                            $record,

                            $validated['platform'],

                            $validated['operation'],

                            $user

                        );

                        Notification::make()

                            ->title(
                                'Distribusi berhasil diperbarui'
                            )

                            ->body($message)

                            ->success()

                            ->send();

                    } catch (DomainException $exception) {

                        Notification::make()

                            ->title(
                                'Tindakan tidak dapat dilakukan'
                            )

                            ->body(
                                $exception->getMessage()
                            )

                            ->warning()

                            ->send();

                    } catch (Throwable $exception) {

                        Notification::make()

                            ->title(
                                'Distribusi belum berhasil diperbarui'
                            )

                            ->body(
                                'Periksa konfigurasi database dan status distribusi.'
                            )

                            ->danger()

                            ->send();

                    }
                }
            );
    }

    /**
     * Membuat kolom rekonsiliasi publikasi.
     */
    private static function reconciliationColumn(): TextColumn
    {
        return TextColumn::make(
            'social_publication_reconciliation'
        )

            ->label('Rekonsiliasi')

            ->state(
                function (Model $record): string {

                    if (
                        ! SocialMediaReconciliationAction::canAccess(
                            $record
                        )
                    ) {

                        return '—';

                    }

                    if (
                        ! SocialMediaReconciliationAction::hasUncertainPublication(
                            $record
                        )
                    ) {

                        return '—';

                    }

                    return 'Verifikasi';
                }
            )

            ->color(
                fn (string $state): string =>
                    $state === 'Verifikasi'
                        ? 'warning'
                        : 'gray'
            )

            ->icon(
                fn (string $state): ?string =>
                    $state === 'Verifikasi'

                        ? 'heroicon-o-magnifying-glass-circle'

                        : null
            )

            ->disabledClick(
                fn (Model $record): bool =>

                    ! SocialMediaReconciliationAction::canAccess(
                        $record
                    )

                    || ! SocialMediaReconciliationAction::hasUncertainPublication(
                        $record
                    )
            )

            ->tooltip(
                fn (Model $record): string =>

                    SocialMediaReconciliationAction::hasUncertainPublication(
                        $record
                    )

                        ? 'Periksa posting yang hasil pengirimannya belum dapat dipastikan.'

                        : 'Tidak ada distribusi yang memerlukan rekonsiliasi.'
            )

            ->action(
                SocialMediaReconciliationAction::make()
            )

            ->toggleable();
    }

    /**
     * Memastikan administrator terautentikasi.
     */
    private static function authenticatedUser(): User
    {
        $user = Filament::auth()->user();

        abort_unless(
            $user instanceof User,
            403
        );

        return $user;
    }

    /**
     * Mengambil distribusi berdasarkan platform.
     */
    private static function findPublication(
        Model $record,
        string $platform
    ): ?SocialMediaPublication {

        return $record

            ->socialMediaPublications

            ->first(
                fn (
                    SocialMediaPublication $publication
                ): bool =>

                    $publication->account?->platform
                        === $platform
            );
    }

    /**
     * Mendapatkan status distribusi.
     */
    private static function resolveStatus(
        Model $record,
        string $platform
    ): string {

        return self::findPublication(
            $record,
            $platform
        )?->status ?? 'not_configured';
    }

    /**
     * Mendapatkan status website.
     */
    private static function websiteStatus(
        Model $record
    ): string {

        if ($record->status !== 'published') {

            return 'draft';

        }

        if (
            $record->published_at !== null

            && $record->published_at->isFuture()
        ) {

            return 'scheduled';

        }

        return 'published';
    }

    /**
     * Mendapatkan label status website.
     */
    private static function websiteLabel(
        Model $record
    ): string {

        return match (
            self::websiteStatus($record)
        ) {

            'published' => 'Published',

            'scheduled' => 'Scheduled',

            default => 'Draft',

        };
    }

    /**
     * Mendapatkan warna status website.
     */
    private static function websiteColor(
        Model $record
    ): string {

        return match (
            self::websiteStatus($record)
        ) {

            'published' => 'success',

            'scheduled' => 'warning',

            default => 'gray',

        };
    }
}
