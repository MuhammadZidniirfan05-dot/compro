<?php

namespace App\Observers;

use App\Models\Achievement;
use App\Models\ItProject;
use App\Models\News;
use App\Models\OrganizationUnit;
use App\Models\Page;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\TeamMember;
use App\Services\HtmlSanitizerService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class HtmlContentObserver
{
    private const HTML_FIELDS = [

        News::class => [
            'content',
        ],

        Publication::class => [
            'content',
        ],

        ItProject::class => [
            'description',
        ],

        ProjectTechnology::class => [
            'description',
            'specifications',
        ],

        Page::class => [
            'content',
        ],

        TeamMember::class => [
            'biography',
        ],

        OrganizationUnit::class => [
            'description',
        ],

        Achievement::class => [
            'description',
        ],

    ];

    /**
     * Melakukan sanitasi sebelum data disimpan.
     */
    public function saving(Model $model): void
    {
        $fields = self::HTML_FIELDS[
            get_class($model)
        ] ?? [];

        if (empty($fields)) {
            return;
        }

        $sanitizer = app(
            HtmlSanitizerService::class
        );

        foreach ($fields as $field) {

            if (! $model->isDirty($field)) {
                continue;
            }

            $value = $model->getAttribute($field);

            if ($value === null) {
                continue;
            }

            if (! is_string($value)) {
                throw ValidationException::withMessages([
                    "data.{$field}" =>
                        'Konten harus berupa teks HTML.',
                ]);
            }

            if (
                mb_strlen($value)
                > HtmlSanitizerService::MAX_LENGTH
            ) {
                throw ValidationException::withMessages([
                    "data.{$field}" =>
                        'Konten terlalu panjang.',
                ]);
            }

            $sanitized = $this->sanitizeFieldValue($model, $field, $value, $sanitizer);

            // Menyesuaikan batas kolom TEXT MySQL.

            if (
                $model instanceof TeamMember
                || $model instanceof OrganizationUnit
                || $model instanceof Achievement
            ) {
                if (strlen($sanitized ?? '') > 65535) {
                    throw ValidationException::withMessages([
                        "data.{$field}" =>
                            'Ukuran konten melebihi kapasitas penyimpanan.',
                    ]);
                }
            }

            $model->setAttribute(
                $field,
                $sanitized
            );
        }
    }

    /**
     * Sanitasi field HTML atau JSON terstruktur pada halaman perusahaan.
     */
    private function sanitizeFieldValue(
        Model $model,
        string $field,
        string $value,
        HtmlSanitizerService $sanitizer
    ): ?string {
        if (
            $model instanceof Page
            && $field === 'content'
            && in_array($model->getAttribute('page_key'), ['vision-mission', 'company-goals'], true)
        ) {
            $decoded = json_decode($value, true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return json_encode(
                    $this->sanitizePlainJsonArray($decoded),
                    JSON_UNESCAPED_UNICODE
                ) ?: null;
            }
        }

        return $sanitizer->sanitize($value);
    }

    /**
     * Bersihkan tag HTML pada seluruh nilai string dalam struktur JSON.
     *
     * @param  array<mixed>  $items
     * @return array<mixed>
     */
    private function sanitizePlainJsonArray(array $items): array
    {
        foreach ($items as $key => $value) {
            if (is_array($value)) {
                $items[$key] = $this->sanitizePlainJsonArray($value);
            } elseif (is_string($value)) {
                $items[$key] = trim(strip_tags($value));
            }
        }

        return $items;
    }
}