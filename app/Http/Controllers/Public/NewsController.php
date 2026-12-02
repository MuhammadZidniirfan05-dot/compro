<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\News;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class NewsController extends Controller
{
    /**
     * Menampilkan daftar berita publik.
     */
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim($validated['search'] ?? '');

        // Mengambil berita yang sudah layak dipublikasikan.
        $query = News::published();

        // Pencarian berita.
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', '%' . $search . '%')
                    ->orWhere('excerpt', 'like', '%' . $search . '%')
                    ->orWhere('content', 'like', '%' . $search . '%');
            });
        }

        // Pagination berita.
        $news = $query
            ->orderByRaw(
                'COALESCE(published_at, created_at) DESC'
            )
            ->orderByDesc('id')
            ->paginate(9, [
                'id',
                'title',
                'slug',
                'excerpt',
                'featured_image',
                'published_at',
                'views_count',
                'created_at',
            ])
            ->withQueryString();

        return Inertia::render(
            'Publications/News/Index',
            [
                'title' => 'Berita',
                'news' => $news,

                'filters' => [
                    'search' => $search,
                ],
            ]
        );
    }

    /**
     * Menampilkan detail berita berdasarkan slug.
     */
    public function show(string $slug): Response
    {
        // Hanya berita yang sudah boleh ditampilkan
        // kepada pengunjung yang dapat diakses.
        $news = News::published()
            ->with('author:id,name')
            ->where('slug', $slug)
            ->firstOrFail([
                'id',
                'user_id',
                'title',
                'slug',
                'excerpt',
                'content',
                'featured_image',
                'published_at',
                'seo_title',
                'seo_description',
                'views_count',
                'created_at',
                'updated_at',
            ]);

        // Menambah jumlah kunjungan berita.
        $news->increment('views_count');

        // Mengambil berita terkait berdasarkan publikasi terbaru.
        $relatedNews = News::published()
            ->where('id', '!=', $news->id)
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
                'featured_image',
                'published_at',
                'created_at',
            ]);

        return Inertia::render(
            'Publications/News/Show',
            [
                'title' => $news->title,
                'news' => $news,
                'relatedNews' => $relatedNews,

                'seo' => [
                    'title' => $news->seo_title
                        ?: $news->title,

                    'description' => $news->seo_description
                        ?: $news->excerpt,
                ],
            ]
        );
    }
}
