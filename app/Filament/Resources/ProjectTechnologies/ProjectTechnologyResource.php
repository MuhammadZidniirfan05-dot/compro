<?php

namespace App\Filament\Resources\ProjectTechnologies;

use App\Filament\Resources\ProjectTechnologies\Pages\CreateProjectTechnology;
use App\Filament\Resources\ProjectTechnologies\Pages\EditProjectTechnology;
use App\Filament\Resources\ProjectTechnologies\Pages\ListProjectTechnologies;
use App\Filament\Resources\ProjectTechnologies\Schemas\ProjectTechnologyForm;
use App\Filament\Resources\ProjectTechnologies\Tables\ProjectTechnologiesTable;
use App\Filament\Shared\Tables\SocialMediaStatusColumns;
use App\Models\ProjectTechnology;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class ProjectTechnologyResource extends Resource
{
    protected static ?string $model =
        ProjectTechnology::class;

    protected static ?string $recordTitleAttribute =
        'title';

    protected static ?string $navigationLabel =
        'Project Teknologi';

    protected static ?string $modelLabel =
        'proyek teknologi';

    protected static ?string $pluralModelLabel =
        'proyek teknologi';

    protected static string|UnitEnum|null $navigationGroup =
        'Publikasi';

    protected static ?int $navigationSort = 4;

    /**
     * Konfigurasi Form Project Teknologi.
     */
    public static function form(
        Schema $schema
    ): Schema {

        return ProjectTechnologyForm::configure(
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

            ProjectTechnologiesTable::configure(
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
                ListProjectTechnologies::route('/'),

            'create' =>
                CreateProjectTechnology::route('/create'),

            'edit' =>
                EditProjectTechnology::route('/{record}/edit'),

        ];
    }
}
