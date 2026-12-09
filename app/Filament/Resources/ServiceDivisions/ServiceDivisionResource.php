<?php

namespace App\Filament\Resources\ServiceDivisions;

use App\Filament\Resources\ServiceDivisions\Pages\CreateServiceDivision;
use App\Filament\Resources\ServiceDivisions\Pages\EditServiceDivision;
use App\Filament\Resources\ServiceDivisions\Pages\ListServiceDivisions;
use App\Filament\Resources\ServiceDivisions\Schemas\ServiceDivisionForm;
use App\Filament\Resources\ServiceDivisions\Tables\ServiceDivisionsTable;
use App\Models\ServiceDivision;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use UnitEnum;

class ServiceDivisionResource extends Resource
{
    protected static ?string $model = ServiceDivision::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationLabel = 'Layanan';

    protected static ?string $modelLabel = 'divisi layanan';

    protected static ?string $pluralModelLabel = 'divisi layanan';

    protected static string|UnitEnum|null $navigationGroup = 'Tentang Kami';

    protected static ?int $navigationSort = 6;

    protected static bool $shouldRegisterNavigation = false;

    public static function form(Schema $schema): Schema
    {
        return ServiceDivisionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ServiceDivisionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListServiceDivisions::route('/'),
            'create' => CreateServiceDivision::route('/create'),
            'edit' => EditServiceDivision::route('/{record}/edit'),
        ];
    }
}
