<?php

namespace App\Filament\Pages;

use UnitEnum;

class ManageVisionMission extends BaseCompanyPage
{
    protected static ?string $title = 'Visi & Misi';

    protected static ?string $navigationLabel = 'Visi & Misi';

    protected static string|UnitEnum|null $navigationGroup = 'Tentang Kami';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'visi-misi';

    protected ?string $subheading = 'Kelola Visi, Misi, dan gambar utama perusahaan.';

    protected static function pageKey(): string
    {
        return 'vision-mission';
    }

    protected static function defaultTitle(): string
    {
        return 'Visi dan Misi';
    }

    protected static function defaultSlug(): string
    {
        return 'visi-misi';
    }
}
