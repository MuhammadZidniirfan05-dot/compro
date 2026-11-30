<?php

namespace App\Filament\Resources\Publications;

use App\Filament\Resources\Publications\Pages\CreatePublication;
use App\Filament\Resources\Publications\Pages\EditPublication;
use App\Filament\Resources\Publications\Pages\ListPublications;
use App\Filament\Resources\Publications\Schemas\PublicationForm;
use App\Filament\Resources\Publications\Tables\PublicationsTable;
use App\Filament\Shared\Tables\SocialMediaStatusColumns;
use App\Models\Publication;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class PublicationResource extends Resource
{
    protected static ?string $model =
        Publication::class;

    protected static ?string $recordTitleAttribute =
        'title';

    protected static ?string $navigationLabel =
        'Publikasi Riset';

    protected static ?string $modelLabel =
        'publikasi';

    protected static ?string $pluralModelLabel =
        'publikasi';

    protected static string|UnitEnum|null $navigationGroup =
        'Publikasi';

    protected static ?int $navigationSort = 2;

    /**
     * Konfigurasi Form Publikasi Riset.
     */
    public static function form(
        Schema $schema
    ): Schema {

        return PublicationForm::configure(
            $schema
        );
    }

    /**
     * Konfigurasi tabel dan status distribusi.
     */
    public static function table(
        Table $table
    ): Table {

        return SocialMediaStatusColumns::configure(

            PublicationsTable::configure(
                $table
            )

        );
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [

            'index' =>
                ListPublications::route('/'),

            'create' =>
                CreatePublication::route('/create'),

            'edit' =>
                EditPublication::route('/{record}/edit'),

        ];
    }
}
