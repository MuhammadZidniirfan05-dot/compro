<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Public\Concerns\FiltersByYear;
use App\Models\ItProject;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ItProjectController extends Controller
{
    use FiltersByYear;

    /**
     * Menampilkan daftar portofolio Project IT.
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

        // Mengambil proyek yang sudah boleh dipublikasikan.
        $baseQuery = ItProject::published();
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

        // Pencarian proyek.
        if ($search !== '') {
            $keyword = '%' . $search . '%';

            $query->where(function ($query) use ($keyword) {
                $query
                    ->where('title', 'like', $keyword)
                    ->orWhere('excerpt', 'like', $keyword)
                    ->orWhere('description', 'like', $keyword)
                    ->orWhere('client', 'like', $keyword)
                    ->orWhereRaw(
                        'CAST(technologies AS CHAR) LIKE ?',
                        [$keyword]
                    );
            });
        }

        // Pagination proyek.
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
                'thumbnail',
                'technologies',
                'project_url',
                'demo_url',
                'started_at',
                'completed_at',
                'published_at',
                'created_at',
            ])
            ->withQueryString();

        return Inertia::render(
            'Publications/ITProjects/Index',
            [
                'title' => 'Project IT',

                'projects' => $projects,

                'filters' => [
                    'search' => $search,
                    'year' => $year,
                ],
                'availableYears' => $availableYears,
            ]
        );
    }

    /**
     * Menampilkan detail proyek berdasarkan slug.
     */
    public function show(string $slug): Response
    {
        $project = ItProject::published()
            ->where('slug', $slug)
            ->firstOrFail([
                'id',
                'user_id',
                'title',
                'slug',
                'excerpt',
                'description',
                'client',
                'thumbnail',
                'gallery',
                'technologies',
                'project_url',
                'demo_url',
                'started_at',
                'completed_at',
                'published_at',
                'seo_title',
                'seo_description',
                'created_at',
            ]);

        // Mengambil proyek terkait berdasarkan proyek terbaru.
        $relatedProjects = ItProject::published()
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
                'client',
                'thumbnail',
                'technologies',
                'completed_at',
            ]);

        return Inertia::render(
            'Publications/ITProjects/Show',
            [
                'title' => $project->title,

                'project' => $project,

                'relatedProjects' => $relatedProjects,

                'seo' => [
                    'title' => $project->seo_title
                        ?: $project->title,

                    'description' =>
                        $project->seo_description
                        ?: $project->excerpt,
                ],
            ]
        );
    }
}
