<?php

namespace App\Services\SocialMedia;

use App\Models\SocialMediaAccount;
use App\Models\SocialMediaPublication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Throwable;

class SocialMediaPermalinkService
{
    /**
     * Batas jumlah posting setiap request.
     */
    private const PAGE_LIMIT = 50;

    /**
     * Batas halaman per akun dalam satu proses.
     */
    private const MAX_PAGES = 3;

    public function __construct(
        private readonly MetaApiClient $client
    ) {
    }

    /**
     * Memperbarui permalink yang belum tersedia.
     */
    public function refreshMissing(): array
    {
        $summary = [
            'accounts_checked' => 0,
            'updated' => 0,
            'failed' => 0,
            'skipped' => 0,
        ];

        if (! config(
            'social_media.publishing.enabled',
            false
        )) {
            return $summary;
        }

        $accounts = SocialMediaAccount::query()
            ->where('is_active', true)
            ->whereIn('platform', [
                'facebook',
                'instagram',
            ])
            ->get();

        foreach ($accounts as $account) {

            try {

                if (! $this->accountReady($account)) {

                    $summary['skipped']++;

                    continue;
                }

                // Hindari request API jika seluruh
                // distribusi sudah memiliki permalink.

                if (! $this->missingQuery($account)->exists()) {

                    continue;
                }

                $summary['accounts_checked']++;

                $summary['updated'] +=
                    $this->refreshAccount($account);

            } catch (Throwable $exception) {

                // Jangan mencatat exception mentah.
                // Request dapat mengandung kredensial.

                $summary['failed']++;
            }
        }

        return $summary;
    }

    /**
     * Memastikan akun memenuhi persyaratan.
     */
    private function accountReady(
        SocialMediaAccount $account
    ): bool {

        if (! $account->isConfigured()) {
            return false;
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

        return filled($expectedId)

            && ctype_digit(
                (string) $account->external_account_id
            )

            && (string) $expectedId
                === (string) $account->external_account_id;
    }

    /**
     * Mengambil distribusi yang telah diterbitkan
     * tetapi belum mempunyai permalink.
     */
    private function missingQuery(
        SocialMediaAccount $account
    ): Builder {

        return SocialMediaPublication::query()

            ->where(
                'social_media_account_id',
                $account->getKey()
            )

            ->where(
                'status',
                'published'
            )

            ->whereNotNull(
                'external_post_id'
            )

            ->where(
                'external_post_id',
                '!=',
                ''
            )

            ->where(
                function (Builder $query): void {

                    $query

                        ->whereNull(
                            'external_post_url'
                        )

                        ->orWhere(
                            'external_post_url',
                            ''
                        );
                }
            );
    }

    /**
     * Memeriksa daftar posting dari satu akun.
     */
    private function refreshAccount(
        SocialMediaAccount $account
    ): int {

        $updated = 0;

        $cursor = null;

        $seenCursors = [];

        for (
            $page = 1;
            $page <= self::MAX_PAGES;
            $page++
        ) {

            if (! config(
                'social_media.publishing.enabled',
                false
            )) {
                break;
            }

            $response = $this->fetchPosts(
                $account,
                $cursor
            );

            $posts = $response['data'] ?? null;

            if (! is_array($posts)) {

                throw new MetaApiException(
                    'invalid_permalink_response',
                    'Daftar posting tidak dapat diperiksa.'
                );
            }

            if ($posts === []) {
                break;
            }

            foreach ($posts as $post) {

                if (! is_array($post)) {
                    continue;
                }

                $postId = (string) (
                    $post['id'] ?? ''
                );

                if (! $this->validPostId(
                    $account,
                    $postId
                )) {
                    continue;
                }

                $url = match ($account->platform) {

                    'facebook' =>
                        $post['permalink_url'] ?? null,

                    'instagram' =>
                        $post['permalink'] ?? null,

                    default => null,
                };

                if (
                    ! is_string($url)
                    || ! $this->validPermalink(
                        $account->platform,
                        $url
                    )
                ) {
                    continue;
                }

                if ($this->storePermalink(
                    $account,
                    $postId,
                    $url
                )) {

                    $updated++;
                }
            }

            // Hentikan pencarian jika tidak ada lagi
            // distribusi yang membutuhkan permalink.

            if (! $this->missingQuery($account)->exists()) {

                break;
            }

            // PAGINATION
            //
            // Jangan membuka URL paging.next.
            // Gunakan cursor pada endpoint Meta
            // yang telah ditentukan sebelumnya.


            if (blank(
                data_get($response, 'paging.next')
            )) {

                break;
            }

            $nextCursor = data_get(
                $response,
                'paging.cursors.after'
            );

            if (
                ! is_string($nextCursor)

                || blank($nextCursor)

                || strlen($nextCursor) > 4096

                || in_array(
                    $nextCursor,
                    $seenCursors,
                    true
                )
            ) {

                break;
            }

            $seenCursors[] = $nextCursor;

            $cursor = $nextCursor;
        }

        return $updated;
    }

    /**
     * Mengambil daftar posting melalui
     * endpoint resmi akun tujuan.
     */
    private function fetchPosts(
        SocialMediaAccount $account,
        ?string $cursor = null
    ): array {

        $current = SocialMediaAccount::query()
            ->whereKey($account->getKey())
            ->first();

        if (
            $current === null

            || ! $this->sameAccount(
                $account,
                $current
            )

            || ! $this->accountReady($current)
        ) {

            throw new MetaApiException(
                'account_not_ready',
                'Konfigurasi akun berubah atau belum siap.'
            );
        }

        $endpoint = match ($current->platform) {

            'facebook' =>
                $current->external_account_id
                    . '/published_posts',

            'instagram' =>
                $current->external_account_id
                    . '/media',

            default =>
                throw new MetaApiException(
                    'unsupported_platform',
                    'Platform tidak didukung.'
                ),
        };

        $fields = match ($current->platform) {

            'facebook' =>
                'id,permalink_url',

            'instagram' =>
                'id,permalink',
        };

        $parameters = [

            'fields' => $fields,

            'limit' => self::PAGE_LIMIT,

        ];

        // Gunakan cursor, bukan URL paging.next.

        if (filled($cursor)) {

            $parameters['after'] = $cursor;
        }

        return $this->client->get(

            $endpoint,

            (string) $current->access_token,

            $parameters

        );
    }

    /**
     * Memvalidasi identitas posting.
     */
    private function validPostId(
        SocialMediaAccount $account,
        string $postId
    ): bool {

        if (
            blank($postId)
            || strlen($postId) > 100
        ) {

            return false;
        }

        return match ($account->platform) {

            'facebook' =>

                preg_match(
                    '/^[0-9]+_[0-9]+$/D',
                    $postId
                ) === 1

                && str_starts_with(
                    $postId,
                    $account->external_account_id
                        . '_'
                ),

            'instagram' =>

                preg_match(
                    '/^[0-9]+$/D',
                    $postId
                ) === 1,

            default => false,

        };
    }

    /**
     * Memastikan permalink berasal dari
     * domain resmi platform media sosial.
     */
    private function validPermalink(
        string $platform,
        string $url
    ): bool {

        if (
            blank($url)

            || strlen($url) > 255

            || ! filter_var(
                $url,
                FILTER_VALIDATE_URL
            )

            || parse_url(
                $url,
                PHP_URL_SCHEME
            ) !== 'https'

            || parse_url(
                $url,
                PHP_URL_USER
            ) !== null

            || parse_url(
                $url,
                PHP_URL_PASS
            ) !== null
        ) {

            return false;
        }

        $host = strtolower(
            (string) parse_url(
                $url,
                PHP_URL_HOST
            )
        );

        $allowedHosts = match ($platform) {

            'facebook' => [

                'facebook.com',

                'www.facebook.com',

                'm.facebook.com',

            ],

            'instagram' => [

                'instagram.com',

                'www.instagram.com',

            ],

            default => [],

        };

        if (! in_array(
            $host,
            $allowedHosts,
            true
        )) {

            return false;
        }

        // Memastikan port menggunakan HTTPS.

        $port = parse_url(
            $url,
            PHP_URL_PORT
        );

        if (
            $port !== null
            && $port !== 443
        ) {

            return false;
        }

        // Tautan tidak boleh mengandung
        // kredensial Meta API.

        $query = (string) parse_url(
            $url,
            PHP_URL_QUERY
        );

        parse_str(
            $query,
            $parameters
        );

        $parameters = array_change_key_case(
            $parameters,
            CASE_LOWER
        );

        foreach ([
            'access_token',
            'input_token',
            'appsecret_proof',
            'app_secret',
            'client_secret',
        ] as $credential) {

            if (array_key_exists(
                $credential,
                $parameters
            )) {

                return false;
            }
        }

        return true;
    }

    /**
     * Menyimpan permalink tanpa mengubah
     * status publikasi.
     */
    private function storePermalink(
        SocialMediaAccount $account,
        string $postId,
        string $url
    ): bool {

        if (
            ! $this->validPostId(
                $account,
                $postId
            )

            || ! $this->validPermalink(
                $account->platform,
                $url
            )
        ) {

            return false;
        }

        return DB::transaction(
            function () use (
                $account,
                $postId,
                $url
            ): bool {

                // Memeriksa sakelar utama kembali.

                if (! config(
                    'social_media.publishing.enabled',
                    false
                )) {

                    return false;
                }

                // KUNCI 1: AKUN MEDIA SOSIAL

                $currentAccount =
                    SocialMediaAccount::query()

                        ->whereKey(
                            $account->getKey()
                        )

                        ->lockForUpdate()

                        ->first();

                if (
                    $currentAccount === null

                    || ! $this->sameAccount(
                        $account,
                        $currentAccount
                    )

                    || ! $this->accountReady(
                        $currentAccount
                    )
                ) {

                    return false;
                }

                // KUNCI 2: DISTRIBUSI PUBLIKASI
                //
                // Periksa apakah Post ID tercatat
                // pada lebih dari satu distribusi.

                $publications =
                    SocialMediaPublication::query()

                        ->where(
                            'social_media_account_id',
                            $currentAccount->getKey()
                        )

                        ->where(
                            'external_post_id',
                            $postId
                        )

                        ->orderBy('id')

                        ->limit(2)

                        ->lockForUpdate()

                        ->get();

                if ($publications->count() !== 1) {

                    return false;
                }

                $publication =
                    $publications->first();

                // Hanya distribusi Published
                // yang belum memiliki permalink.

                if (
                    $publication->status !== 'published'

                    || filled(
                        $publication->external_post_url
                    )
                ) {

                    return false;
                }

                // SIMPAN PERMALINK
                //
                // Tidak mengubah status, caption,
                // Post ID, atau waktu publikasi.

                $publication->forceFill([

                    'external_post_url' => $url,

                ])->save();

                // SIMPAN AUDIT TRAIL

                $publication->logs()->create([

                    'platform' =>
                        $currentAccount->platform,

                    'action' => 'verify',

                    'status' => 'success',

                    'attempt_number' =>
                        $publication->attempt_count,

                    'external_post_id' =>
                        $postId,

                    'message' =>
                        'Permalink posting berhasil diperbarui melalui Meta API. Tidak dilakukan pengiriman ulang.',

                ]);

                return true;
            }
        );
    }

    /**
     * Memastikan konfigurasi akun tidak berubah
     * selama pemeriksaan permalink.
     */
    private function sameAccount(
        SocialMediaAccount $previous,
        SocialMediaAccount $current
    ): bool {

        return (string) $previous->getKey()
                === (string) $current->getKey()

            && $previous->platform
                === $current->platform

            && (string) $previous->external_account_id
                === (string) $current->external_account_id

            && $previous->getRawOriginal('access_token')
                === $current->getRawOriginal('access_token')

            && $previous->getRawOriginal('connected_at')
                === $current->getRawOriginal('connected_at')

            && $previous->getRawOriginal('token_expires_at')
                === $current->getRawOriginal('token_expires_at')

            && (bool) $previous->is_active
                === (bool) $current->is_active;
    }
}
