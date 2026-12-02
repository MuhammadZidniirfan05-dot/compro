<?php

namespace App\Filament\Resources\ProjectTechnologies\Tables;

use App\Models\ProjectTechnology;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProjectTechnologiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                ImageColumn::make('thumbnail')
                    ->label('Gambar')
                    ->disk('public')
                    ->visibility('public')
                    ->square()
                    ->size(60),

                TextColumn::make('title')
                    ->label('Nama Proyek')
                    ->searchable()
                    ->sortable()
                    ->limit(60)
                    ->wrap(),

                TextColumn::make('client')
                    ->label('Klien / Instansi')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('location')
                    ->label('Lokasi')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('technologies')
                    ->label('Teknologi')
                    ->badge()
                    ->color('gray')
                    ->limitList(3)
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('development_status')
                    ->label('Pengembangan')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string =>
                            ProjectTechnology::DEVELOPMENT_STATUSES[
                                $state
                            ] ?? $state
                    )
                    ->color(
                        fn (string $state): string =>
                            match ($state) {
                                'concept' => 'gray',
                                'research' => 'info',
                                'prototype' => 'warning',
                                'testing' => 'warning',
                                'implementation' => 'primary',
                                'completed' => 'success',
                                default => 'gray',
                            }
                    )
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Publikasi')
                    ->badge()
                    ->formatStateUsing(
                        function (
                            string $state,
                            ProjectTechnology $record
                        ): string {
                            if ($state === 'draft') {
                                return 'Draft';
                            }

                            if (
                                $state === 'published'
                                && $record->published_at?->isFuture()
                            ) {
                                return 'Scheduled';
                            }

                            return $state === 'published'
                                ? 'Published'
                                : $state;
                        }
                    )
                    ->color(
                        function (
                            string $state,
                            ProjectTechnology $record
                        ): string {
                            if ($state === 'draft') {
                                return 'gray';
                            }

                            if (
                                $state === 'published'
                                && $record->published_at?->isFuture()
                            ) {
                                return 'warning';
                            }

                            return $state === 'published'
                                ? 'success'
                                : 'gray';
                        }
                    )
                    ->sortable(),

                TextColumn::make('started_at')
                    ->label('Tanggal Mulai')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('completed_at')
                    ->label('Tanggal Selesai')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('published_at')
                    ->label('Tanggal Publikasi')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('views_count')
                    ->label('Dilihat')
                    ->numeric()
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('author.name')
                    ->label('Pengelola')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

            ])
            ->filters([

                SelectFilter::make('development_status')
                    ->label('Status Pengembangan')
                    ->options(
                        ProjectTechnology::DEVELOPMENT_STATUSES
                    ),

                SelectFilter::make('status')
                    ->label('Status Publikasi')
                    ->options(
                        ProjectTechnology::PUBLICATION_STATUSES
                    ),

            ])
            ->recordActions([

                EditAction::make()
                    ->label('Edit'),

                DeleteAction::make()
                    ->label('Hapus'),

            ])
            ->toolbarActions([

                BulkActionGroup::make([

                    DeleteBulkAction::make()
                        ->label('Hapus Data Terpilih'),

                ]),

            ])
            ->defaultSort('created_at', 'desc')
            ->paginationPageOptions([
                10,
                25,
                50,
            ])
            ->defaultPaginationPageOption(10)
            ->emptyStateHeading(
                'Belum Ada Project Teknologi'
            )
            ->emptyStateDescription(
                'Tambahkan proyek teknologi pertama melalui tombol Tambah Project Teknologi.'
            );
    }
}
