<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use App\Models\SocialMediaAccount;
use App\Models\User;
use App\Services\SocialMedia\MetaAccountVerificationService;
use App\Services\SocialMedia\SocialMediaAccountActivationService;
use App\Services\SocialMedia\SocialMediaAccountService;
use BackedEnum;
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

    protected static string|BackedEnum|null $navigationIcon =
        'heroicon-o-share';

    protected static ?int $navigationSort = 10;

    protected static ?string $slug =
        'social-media-connections';

    protected ?string $subheading =
        'Kelola koneksi Facebook, Instagram, dan AI Caption Generator BATANI.';

    /**
     * Otorisasi halaman.
     */
    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User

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

            Action::make('importConfiguration')

                ->label('Muat Konfigurasi')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')

                ->disabled(
                    fn (): bool => $this->publishingEnabled()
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
                    fn () => $this->importConfiguration()
                ),

            Action::make('verifyConnections')

                ->label('Verifikasi Koneksi')
                ->icon('heroicon-o-signal')
                ->color('primary')

                ->requiresConfirmation()

                ->modalHeading(
                    'Verifikasi Koneksi Meta API'
                )

                ->modalDescription(
                    'Sistem akan memeriksa validitas token, permission, masa berlaku akses data, dan identitas akun. Tidak ada postingan yang dikirim.'
                )

                ->modalSubmitActionLabel(
                    'Verifikasi'
                )

                ->action(
                    fn () => $this->verifyConnections()
                ),

            Action::make('activateAccount')

                ->label('Aktifkan Akun')
                ->icon('heroicon-o-check-circle')
                ->color('success')

                ->disabled(
                    fn (): bool => $this->publishingEnabled()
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
                    'Akun harus memenuhi pemeriksaan Token Lifecycle. Aktivasi akun tidak langsung mengirim posting selama publikasi otomatis dinonaktifkan.'
                )

                ->modalSubmitActionLabel(
                    'Aktifkan Akun'
                )

                ->action(
                    fn (array $data) =>
                        $this->activateAccount($data)
                ),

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
                    'Pengiriman baru dihentikan. Access Token dan riwayat tetap tersimpan. Pengiriman yang sudah berlangsung mungkin tetap selesai.'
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
        $this->authorizedUser();

        if ($this->publishingEnabled()) {

            Notification::make()
                ->title('Konfigurasi tidak dapat dimuat')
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
                ->title('Konfigurasi berhasil dimuat')
                ->body(
                    'Konfigurasi Facebook dan Instagram telah dimuat. Lakukan verifikasi koneksi sebelum aktivasi akun.'
                )
                ->success()
                ->send();

        } catch (Throwable $exception) {

            Notification::make()
                ->title('Konfigurasi belum berhasil dimuat')
                ->body(
                    'Periksa environment, struktur database, dan status akun. Akun aktif harus dinonaktifkan terlebih dahulu.'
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
        $this->authorizedUser();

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
                        $label . ' berhasil diverifikasi'
                    )
                    ->body(
                        'Identitas akun, token, permission, dan masa berlaku akses telah diperiksa.'
                    )
                    ->success()
                    ->send();

                continue;
            }

            $message = $result['message']
                ?? 'Koneksi belum berhasil diverifikasi.';

            if (
                $result['account_deactivated'] ?? false
            ) {

                $message .= ' Akun telah dinonaktifkan.';
            }

            if (
                filled($result['error_code'] ?? null)
            ) {

                $message .= ' Kode: '
                    . $result['error_code'];
            }

            Notification::make()
                ->title(
                    $label . ' membutuhkan perhatian'
                )
                ->body($message)
                ->warning()
                ->send();
        }
    }

    /**
     * Mengaktifkan akun.
     */
    private function activateAccount(
        array $data
    ): void {

        $user = $this->authorizedUser();

        $platform = $this->validatePlatform($data);

        try {

            $result = app(
                SocialMediaAccountActivationService::class
            )->activate(
                $platform,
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
                ->title('Aktivasi akun belum berhasil')
                ->body(
                    'Pastikan konfigurasi lengkap, token valid, dan publikasi otomatis dinonaktifkan.'
                )
                ->danger()
                ->send();
        }
    }

    /**
     * Menonaktifkan akun.
     */
    private function deactivateAccount(
        array $data
    ): void {

        $user = $this->authorizedUser();

        $platform = $this->validatePlatform($data);

        try {

            $result = app(
                SocialMediaAccountActivationService::class
            )->deactivate(
                $platform,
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
                ->title('Akun belum berhasil dinonaktifkan')
                ->body(
                    'Periksa konfigurasi akun dan koneksi database.'
                )
                ->danger()
                ->send();
        }
    }

    /**
     * Mengambil informasi akun tanpa
     * mengekspos Access Token.
     */
    public function getConnectionRows(): array
    {
        $this->authorizedUser();

        $accounts = SocialMediaAccount::query()
            ->get()
            ->keyBy('platform');

        $rows = [];

        foreach (
            SocialMediaAccount::PLATFORMS
            as $platform => $label
        ) {

            $account = $accounts->get($platform);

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

            [$status, $statusColor] =
                $this->resolveConnectionStatus(
                    $account,
                    $tokenAvailable,
                    $tokenReadable
                );

            $rows[$platform] = [

                'platform' => $platform,

                'label' => $label,

                'name' =>
                    $account?->name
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

                'data_access_expires_at' =>
                    $account?->data_access_expires_at
                        ?->format('d/m/Y H:i'),

                'connected_at' =>
                    $account?->connected_at
                        ?->format('d/m/Y H:i'),

                'last_verification_at' =>
                    $account?->last_verification_at
                        ?->format('d/m/Y H:i'),

                'verification_status' =>
                    $account?->verification_status
                    ?? 'pending',

                'verification_status_label' =>
                    $account?->getVerificationStatusLabel()
                    ?? 'Menunggu Verifikasi',

                'verification_fresh' =>
                    $account?->hasFreshVerification()
                    ?? false,

                'is_active' =>
                    (bool) $account?->is_active,

                'ready_for_publishing' =>
                    $account?->isConfigured()
                    ?? false,

                'status' => $status,

                'status_color' => $statusColor,
            ];
        }

        return $rows;
    }

    /**
     * Menentukan status kesehatan koneksi.
     */
    private function resolveConnectionStatus(
        ?SocialMediaAccount $account,
        bool $tokenAvailable,
        bool $tokenReadable
    ): array {

        if ($account === null) {

            return [
                'Belum Dikonfigurasi',
                'gray',
            ];
        }

        if (! $tokenReadable) {

            return [
                'Token Tidak Dapat Dibaca',
                'danger',
            ];
        }

        if (
            ! $tokenAvailable
            || blank($account->external_account_id)
        ) {

            return [
                'Belum Dikonfigurasi',
                'gray',
            ];
        }

        if ($account->tokenHasExpired()) {

            return [
                'Token Kedaluwarsa',
                'danger',
            ];
        }

        if ($account->dataAccessHasExpired()) {

            return [
                'Akses Data Kedaluwarsa',
                'danger',
            ];
        }

        if (
            $account->verification_status === 'invalid'
        ) {

            return [
                'Token Tidak Valid',
                'danger',
            ];
        }

        if (
            $account->verification_status === 'unavailable'
        ) {

            return [
                'Pemeriksaan Terganggu',
                'warning',
            ];
        }

        if (
            $account->verification_status !== 'valid'
        ) {

            return [
                'Menunggu Verifikasi',
                'warning',
            ];
        }

        if (
            ! $account->hasFreshVerification()
        ) {

            return [
                'Perlu Verifikasi Ulang',
                'warning',
            ];
        }

        $expectedId = match ($account->platform) {

            'facebook' => config(
                'social_media.meta.facebook.page_id'
            ),

            'instagram' => config(
                'social_media.meta.instagram.account_id'
            ),

            default => null,
        };

        if (
            blank($expectedId)
            || (string) $expectedId
                !== (string) $account->external_account_id
        ) {

            return [
                'Identitas Akun Tidak Sesuai',
                'danger',
            ];
        }

        if (! $account->is_active) {

            return [
                'Terverifikasi - Nonaktif',
                'info',
            ];
        }

        if ($account->isConfigured()) {

            return [
                'Aktif - Terverifikasi',
                'success',
            ];
        }

        return [
            'Belum Siap Digunakan',
            'warning',
        ];
    }

    /**
     * Mengambil konfigurasi sistem
     * tanpa menampilkan kredensial.
     */
    public function getSystemConfiguration(): array
    {
        $this->authorizedUser();

        return [

            'publishing_enabled' =>
                $this->publishingEnabled(),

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
                    config('social_media.gemini.api_key')
                ),

            'gemini_daily_limit' =>
                config(
                    'social_media.gemini.daily_limit'
                ),

            'queue_connection' =>
                config('queue.default'),

            'verification_interval_minutes' =>
                config(
                    'meta_token.verification_interval_minutes',
                    60
                ),

            'max_verification_age_minutes' =>
                config(
                    'meta_token.max_verification_age_minutes',
                    120
                ),

            'approval_not_before_configured' =>
                filled(
                    config(
                        'social_media_safety.approval_not_before'
                    )
                ),
        ];
    }

    /**
     * Memastikan administrator berwenang.
     */
    private function authorizedUser(): User
    {
        $user = Filament::auth()->user();

        abort_unless(
            $user instanceof User
                && static::canAccess(),
            403
        );

        return $user;
    }

    /**
     * Memvalidasi pilihan platform.
     */
    private function validatePlatform(
        array $data
    ): string {

        $validated = Validator::make(
            $data,
            [
                'platform' => [
                    'required',
                    'string',
                    'in:facebook,instagram',
                ],
            ]
        )->validate();

        return $validated['platform'];
    }

    /**
     * Membaca sakelar utama publikasi.
     */
    private function publishingEnabled(): bool
    {
        return (bool) config(
            'social_media.publishing.enabled',
            false
        );
    }
}
