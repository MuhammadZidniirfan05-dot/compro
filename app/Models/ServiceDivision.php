<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'slug',
    'code',
    'short_label',
    'name',
    'summary',
    'image',
    'services',
    'highlights',
    'layout_variant',
    'sort_order',
    'is_active',
])]
class ServiceDivision extends Model
{
    use HasFactory;

    public const LAYOUT_VARIANTS = [
        'overlap-right' => 'Kartu Overlap + Foto Kanan',
        'bento-top' => 'Foto Kiri + 3 Kartu Bawah',
        'navy-glass' => 'Latar Navy + Kartu Kaca',
        'showcase-center' => 'Showcase Terpusat',
    ];

    protected function casts(): array
    {
        return [
            'services' => 'array',
            'highlights' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
