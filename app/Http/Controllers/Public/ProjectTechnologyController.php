<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Public\Concerns\FiltersByYear;
use App\Models\ProjectTechnology;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjectTechnologyController extends Controller
{
    use FiltersByYear;

    /**
     * Menampilkan daftar Project Teknologi.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim($validated['search'] ?? '');
        $year = isset($validated['year']) ? (int) $validated['year'] : null;

        // Mengambil proyek yang sudah boleh ditampilkan.

        $baseQuery = ProjectTechnology::published();
        $availableYears = $this->extractAvailableYears(
            $baseQuery,
            ['completed_at', 'published_at', 'started_at', 'created_at']
        );

        $query = clone $baseQuery;

        $this->applyYearFilter(
            $query,
            'COALESCE(completed_at, published_at, started_at, created_at)',
            $year
        );

        // Pencarian proyek teknologi.

        if ($search !== '') {

            $keyword = '%' . $search . '%';

            $query->where(function ($query) use ($keyword) {

                $query
                    ->where('title', 'like', $keyword)
                    ->orWhere('excerpt', 'like', $keyword)
                    ->orWhere('description', 'like', $keyword)
                    ->orWhere('specifications', 'like', $keyword)
                    ->orWhere('client', 'like', $keyword)
                    ->orWhere('location', 'like', $keyword)
                    ->orWhereRaw(
                        'CAST(technologies AS CHAR) LIKE ?',
                        [$keyword]
                    );

            });
        }

        // Pagination proyek teknologi.

        $projects = $query
            ->orderByRaw(
                'COALESCE(published_at, created_at) DESC'
            )
            ->orderByDesc('id')
            ->paginate(9, [
                'id',
                'title',
                'slug',
                'excerpt',
                'client',
                'location',
                'thumbnail',
                'technologies',
                'development_status',
                'started_at',
                'completed_at',
                'published_at',
                'created_at',
            ])
            ->withQueryString();

        return Inertia::render(
            'Publications/TechnologyProjects/Index',
            [
                'title' => 'Project Teknologi',

                'projects' => $projects,

                'filters' => [
                    'search' => $search,
                    'year' => $year,
                ],
                'availableYears' => $availableYears,

                'developmentStatuses' =>
                    ProjectTechnology::DEVELOPMENT_STATUSES,

                'seo' => [
                    'title' => 'Project Teknologi',

                    'description' =>
                        'Portofolio riset, inovasi, dan pengembangan teknologi BATANI.',
                ],
            ]
        );
    }

    /**
     * Menampilkan detail Project Teknologi.
     */
    public function show(string $slug): Response
    {
        $project = ProjectTechnology::published()
            ->where('slug', $slug)
            ->firstOrFail([
                'id',
                'title',
                'slug',
                'excerpt',
                'description',
                'client',
                'location',
                'specifications',
                'technologies',
                'thumbnail',
                'gallery',
                'video_url',
                'project_url',
                'started_at',
                'completed_at',
                'development_status',
                'published_at',
                'seo_title',
                'seo_description',
                'views_count',
                'created_at',
            ]);

        // Menghitung kunjungan halaman detail.

        $project->increment('views_count');

        // Mengambil proyek teknologi lainnya.

        $relatedProjects = ProjectTechnology::published()
            ->where('id', '!=', $project->id)
            ->orderByRaw(
                'COALESCE(published_at, created_at) DESC'
            )
            ->orderByDesc('id')
            ->limit(3)
            ->get([
                'id',
                'title',
                'slug',
                'excerpt',
                'thumbnail',
                'technologies',
                'development_status',
                'location',
                'published_at',
            ]);

        return Inertia::render(
            'Publications/TechnologyProjects/Show',
            [
                'title' => $project->title,

                'project' => $project,

                'relatedProjects' => $relatedProjects,

                'developmentStatuses' =>
                    ProjectTechnology::DEVELOPMENT_STATUSES,

                'seo' => [
                    'title' =>
                        $project->seo_title
                        ?: $project->title,

                    'description' =>
                        $project->seo_description
                        ?: $project->excerpt,
                ],
            ]
        );
    }
}
