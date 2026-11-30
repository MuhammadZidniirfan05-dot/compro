<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Models\SocialMediaAccount;
use App\Models\User;
use App\Services\SocialMedia\MetaAccountVerificationService;
use App\Services\SocialMedia\SocialMediaAccountService;
use App\Services\SocialMedia\SocialMediaAccountActivationService;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Throwable;
use UnitEnum;

class SocialMediaConnections extends Page
{
    protected string $view =
        'filament.pages.social-media-connections';

    protected static ?string $title =
        'Koneksi Media Sosial';

    protected static ?string $navigationLabel =
        'Koneksi Media Sosial';

    protected static string|UnitEnum|null $navigationGroup =
        'Pengaturan Website';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug =
        'social-media-connections';

    protected ?string $subheading =
        'Kelola koneksi Facebook, Instagram, dan AI Caption Generator BATANI.';

    /**
     * Otorisasi halaman pengaturan media sosial.
     */
    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user !== null
            && Gate::forUser($user)->allows(
                'viewAny',
                SiteSetting::class
            );
    }

    /**
     * Tombol pengelolaan koneksi.
     */
    protected function getHeaderActions(): array
    {
        return [

            // 1. MUAT KONFIGURASI

            Action::make('importConfiguration')
                ->label('Muat Konfigurasi')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->disabled(
                    fn (): bool =>
                        (bool) config(
                            'social_media.publishing.enabled'
                        )
                )
                ->requiresConfirmation()
                ->modalHeading(
                    'Muat Konfigurasi Media Sosial'
                )
                ->modalDescription(
                    'Konfigurasi akun diambil dari environment Laravel. Access Token disimpan secara terenkripsi dan akun tetap dinonaktifkan.'
                )
                ->modalSubmitActionLabel(
                    'Muat Konfigurasi'
                )
                ->action(
                    fn () =>
                        $this->importConfiguration()
                ),

            // 2. VERIFIKASI KONEKSI

            Action::make('verifyConnections')
                ->label('Verifikasi Koneksi')
                ->icon('heroicon-o-signal')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(
                    'Verifikasi Koneksi Meta API'
                )
                ->modalDescription(
                    'Sistem akan memeriksa akses Facebook dan Instagram tanpa membuat postingan.'
                )
                ->modalSubmitActionLabel(
                    'Verifikasi'
                )
                ->action(
                    fn () =>
                        $this->verifyConnections()
                ),

            // 3. AKTIFKAN AKUN

            Action::make('activateAccount')
                ->label('Aktifkan Akun')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->disabled(
                    fn (): bool =>
                        (bool) config(
                            'social_media.publishing.enabled'
                        )
                )
                ->schema([

                    Select::make('platform')
                        ->label('Pilih Platform')
                        ->options(
                            SocialMediaAccount::PLATFORMS
                        )
                        ->required()
                        ->native(false),

                ])
                ->requiresConfirmation()
                ->modalHeading(
                    'Aktifkan Akun Media Sosial'
                )
                ->modalDescription(
                    'Akun akan diverifikasi terlebih dahulu. Aktivasi akun tidak langsung membuat postingan selama publikasi otomatis masih dinonaktifkan.'
                )
                ->modalSubmitActionLabel(
                    'Aktifkan Akun'
                )
                ->action(
                    fn (array $data) =>
                        $this->activateAccount($data)
                ),

            // 4. NONAKTIFKAN AKUN

            Action::make('deactivateAccount')
                ->label('Nonaktifkan Akun')
                ->icon('heroicon-o-pause-circle')
                ->color('danger')
                ->schema([

                    Select::make('platform')
                        ->label('Pilih Platform')
                        ->options(
                            SocialMediaAccount::PLATFORMS
                        )
                        ->required()
                        ->native(false),

                ])
                ->requiresConfirmation()
                ->modalHeading(
                    'Nonaktifkan Akun Media Sosial'
                )
                ->modalDescription(
                    'Pengiriman baru melalui akun ini akan dihentikan. Access Token dan riwayat publikasi tetap tersimpan. Pengiriman yang sudah berlangsung mungkin tetap selesai.'
                )
                ->modalSubmitActionLabel(
                    'Nonaktifkan Akun'
                )
                ->action(
                    fn (array $data) =>
                        $this->deactivateAccount($data)
                ),

        ];
    }

    /**
     * Memuat konfigurasi dari environment.
     */
    private function importConfiguration(): void
    {
        abort_unless(
            static::canAccess(),
            403
        );

        if (config(
            'social_media.publishing.enabled'
        )) {

            Notification::make()
                ->title(
                    'Konfigurasi tidak dapat dimuat'
                )
                ->body(
                    'Nonaktifkan publikasi otomatis terlebih dahulu.'
                )
                ->warning()
                ->send();

            return;
        }

        try {

            app(
                SocialMediaAccountService::class
            )->configureFromEnvironment();

            Notification::make()
                ->title(
                    'Konfigurasi berhasil dimuat'
                )
                ->body(
                    'Akun Facebook dan Instagram telah disimpan. Access Token tersimpan secara terenkripsi.'
                )
                ->success()
                ->send();

        } catch (Throwable $exception) {

            Notification::make()
                ->title(
                    'Konfigurasi belum berhasil dimuat'
                )
                ->body(
                    'Periksa environment, migration database, dan status akun. Akun aktif harus dinonaktifkan terlebih dahulu.'
                )
                ->danger()
                ->send();

        }
    }

    /**
     * Memeriksa koneksi kedua platform.
     */
    private function verifyConnections(): void
    {
        abort_unless(
            static::canAccess(),
            403
        );

        $results = app(
            MetaAccountVerificationService::class
        )->verifyAll();

        foreach ($results as $platform => $result) {

            $label = SocialMediaAccount::PLATFORMS[
                $platform
            ] ?? $platform;

            if ($result['success'] ?? false) {

                Notification::make()
                    ->title(
                        $label . ' berhasil terhubung'
                    )
                    ->body(
                        'Identitas akun berhasil diverifikasi melalui Meta API.'
                    )
                    ->success()
                    ->send();

            } else {

                $message = $result['message']
                    ?? 'Koneksi belum berhasil.';

                if (filled(
                    $result['error_code'] ?? null
                )) {

                    $message .= ' Kode: '
                        . $result['error_code'];

                }

                Notification::make()
                    ->title(
                        $label . ' belum terhubung'
                    )
                    ->body($message)
                    ->danger()
                    ->send();

            }
        }
    }

    /**
     * Mengaktifkan akun pilihan administrator.
     */
    private function activateAccount(
        array $data
    ): void {

        abort_unless(
            static::canAccess(),
            403
        );

        $user = Filament::auth()->user();

        abort_unless(
            $user instanceof User,
            403
        );

        $validated = Validator::make($data, [

            'platform' => [
                'required',
                'string',
                'in:facebook,instagram',
            ],

        ])->validate();

        try {

            $result = app(
                SocialMediaAccountActivationService::class
            )->activate(
                $validated['platform'],
                $user
            );

            Notification::make()
                ->title(
                    $result['name']
                        . ' berhasil diaktifkan'
                )
                ->body(
                    $result['message']
                )
                ->success()
                ->send();

        } catch (Throwable $exception) {

            Notification::make()
                ->title(
                    'Aktivasi akun belum berhasil'
                )
                ->body(
                    'Pastikan konfigurasi telah dimuat, token masih valid, dan publikasi otomatis dinonaktifkan.'
                )
                ->danger()
                ->send();

        }
    }

    /**
     * Menonaktifkan akun pilihan administrator.
     */
    private function deactivateAccount(
        array $data
    ): void {

        abort_unless(
            static::canAccess(),
            403
        );

        $user = Filament::auth()->user();

        abort_unless(
            $user instanceof User,
            403
        );

        $validated = Validator::make($data, [

            'platform' => [
                'required',
                'string',
                'in:facebook,instagram',
            ],

        ])->validate();

        try {

            $result = app(
                SocialMediaAccountActivationService::class
            )->deactivate(
                $validated['platform'],
                $user
            );

            Notification::make()
                ->title(
                    $result['name']
                        . ' berhasil dinonaktifkan'
                )
                ->body(
                    $result['message']
                )
                ->success()
                ->send();

        } catch (Throwable $exception) {

            Notification::make()
                ->title(
                    'Akun belum berhasil dinonaktifkan'
                )
                ->body(
                    'Periksa konfigurasi akun dan koneksi database.'
                )
                ->danger()
                ->send();

        }
    }

    /**
     * Mengambil informasi akun tanpa
     * menampilkan access token.
     */
    public function getConnectionRows(): array
    {
        abort_unless(
            static::canAccess(),
            403
        );

        $accounts = SocialMediaAccount::query()
            ->get()
            ->keyBy('platform');

        $rows = [];

        foreach (
            SocialMediaAccount::PLATFORMS
            as $platform => $label
        ) {

            $account = $accounts->get(
                $platform
            );

            $tokenAvailable = false;

            $tokenReadable = true;

            if ($account !== null) {

                try {

                    $tokenAvailable = filled(
                        $account->access_token
                    );

                } catch (Throwable $exception) {

                    $tokenReadable = false;

                }
            }

            $tokenExpired = $account !== null
                && $account->tokenHasExpired();

            $status = match (true) {

                $account === null =>
                    'Belum Dikonfigurasi',

                ! $tokenReadable =>
                    'Token Tidak Dapat Dibaca',

                ! $tokenAvailable =>
                    'Token Belum Tersedia',

                $tokenExpired =>
                    'Token Kedaluwarsa',

                $account->connected_at === null =>
                    'Menunggu Verifikasi',

                ! $account->is_active =>
                    'Terverifikasi - Nonaktif',

                default =>
                    'Aktif',

            };

            $statusColor = match (true) {

                ! $tokenReadable,
                $tokenExpired => 'danger',

                $account === null,
                ! $tokenAvailable => 'gray',

                $account->connected_at === null =>
                    'warning',

                ! $account->is_active => 'info',

                default => 'success',

            };

            $rows[$platform] = [

                'platform' => $platform,

                'label' => $label,

                'name' => $account?->name
                    ?? 'Belum dikonfigurasi',

                'account_id' =>
                    $account?->external_account_id,

                'username' =>
                    $account?->username,

                'profile_url' =>
                    $account?->profile_url,

                'token_available' =>
                    $tokenAvailable,

                'token_readable' =>
                    $tokenReadable,

                'token_expires_at' =>
                    $account?->token_expires_at
                        ?->format('d/m/Y H:i'),

                'connected_at' =>
                    $account?->connected_at
                        ?->format('d/m/Y H:i'),

                'is_active' =>
                    (bool) $account?->is_active,

                'status' => $status,

                'status_color' => $statusColor,

            ];
        }

        return $rows;
    }

    /**
     * Mengambil konfigurasi sistem tanpa
     * menampilkan informasi rahasia.
     */
    public function getSystemConfiguration(): array
    {
        abort_unless(
            static::canAccess(),
            403
        );

        return [

            'publishing_enabled' =>
                (bool) config(
                    'social_media.publishing.enabled'
                ),

            'meta_version' =>
                config(
                    'social_media.meta.version'
                ),

            'meta_app_id' =>
                config(
                    'social_media.meta.app_id'
                ),

            'gemini_enabled' =>
                (bool) config(
                    'social_media.gemini.enabled'
                ),

            'gemini_model' =>
                config(
                    'social_media.gemini.model'
                ),

            'gemini_free_tier' =>
                (bool) config(
                    'social_media.gemini.free_tier_confirmed'
                ),

            'gemini_key_available' =>
                filled(
                    config(
                        'social_media.gemini.api_key'
                    )
                ),

            'gemini_daily_limit' =>
                config(
                    'social_media.gemini.daily_limit'
                ),

            'queue_connection' =>
                config('queue.default'),

        ];
    }
}
