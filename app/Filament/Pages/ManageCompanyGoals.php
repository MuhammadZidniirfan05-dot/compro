<?php

namespace App\Filament\Pages;

use UnitEnum;

class ManageCompanyGoals extends BaseCompanyPage
{
    protected static ?string $title = 'Tujuan Perusahaan';

    protected static ?string $navigationLabel = 'Tujuan Perusahaan';

    protected static string|UnitEnum|null $navigationGroup = 'Tentang Kami';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'tujuan-perusahaan';

    protected ?string $subheading = 'Kelola daftar Tujuan Perusahaan dan gambar utama.';

    protected static function pageKey(): string
    {
        return 'company-goals';
    }

    protected static function defaultTitle(): string
    {
        return 'Tujuan Perusahaan';
    }

    protected static function defaultSlug(): string
    {
        return 'tujuan-perusahaan';
    }
}
