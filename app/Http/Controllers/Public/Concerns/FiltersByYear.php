<?php

namespace App\Http\Controllers\Public\Concerns;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

trait FiltersByYear
{
    /**
     * Ekstrak daftar tahun unik (urut terbaru) dari query publik.
     *
     * @param  array<int, string>  $dateColumns
     * @return array<int, int>
     */
    protected function extractAvailableYears(Builder $query, array $dateColumns): array
    {
        return (clone $query)
            ->get($dateColumns)
            ->map(function ($item) use ($dateColumns): ?int {
                foreach ($dateColumns as $column) {
                    $value = $item->{$column} ?? null;

                    if (! blank($value)) {
                        return Carbon::parse($value)->year;
                    }
                }

                return null;
            })
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    /**
     * Terapkan filter tahun berdasarkan ekspresi tanggal efektif.
     */
    protected function applyYearFilter(Builder $query, string $dateExpression, ?int $year): void
    {
        if (! $year) {
            return;
        }

        $start = sprintf('%04d-01-01 00:00:00', $year);
        $end = sprintf('%04d-12-31 23:59:59', $year);

        $query->whereRaw("{$dateExpression} BETWEEN ? AND ?", [$start, $end]);
    }
}
