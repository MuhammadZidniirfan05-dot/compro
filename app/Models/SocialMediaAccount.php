<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SocialMediaAccount extends Model
{
    use HasFactory;

    public const PLATFORMS = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
    ];

    protected $fillable = [
        'platform',
        'name',
        'username',
        'profile_url',
    ];

    /**
     * Mencegah access token ikut dikirim
     * melalui serialisasi Model.
     */
    protected $hidden = [
        'access_token',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'connected_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Relasi dengan distribusi publikasi.
     */
    public function publications(): HasMany
    {
        return $this->hasMany(
            SocialMediaPublication::class
        );
    }

    /**
     * Memeriksa kelengkapan konfigurasi akun.
     *
     * Tidak melakukan request ke Meta API.
     */
    public function isConfigured(): bool
    {
        return $this->is_active
            && filled($this->external_account_id)
            && filled($this->access_token)
            && filled($this->connected_at)
            && ! $this->tokenHasExpired();
    }

    /**
     * Memeriksa tanggal kedaluwarsa token.
     */
    public function tokenHasExpired(): bool
    {
        return $this->token_expires_at !== null
            && $this->token_expires_at->lte(now());
    }

    /**
     * Mendapatkan nama platform.
     */
    public function getPlatformLabel(): string
    {
        return self::PLATFORMS[
            $this->platform
        ] ?? $this->platform;
    }
}
