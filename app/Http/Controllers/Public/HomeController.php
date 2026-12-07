<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\CompanyValue;
use App\Models\ItProject;
use App\Models\News;
use App\Models\Page;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\TeamMember;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function index(): Response
    {
        // PROFIL SINGKAT PERUSAHAAN

        $about = Page::published()
            ->where('page_key', 'about')
            ->first([
                'title',
                'slug',
                'excerpt',
                'featured_image',
            ]);

        // 6 BERITA TERBARU

        $latestNews = News::published()
            ->orderByRaw(
                'COALESCE(published_at, created_at) DESC'
            )
            ->orderByDesc('id')
            ->limit(6)
            ->get([
                'id',
                'title',
                'slug',
                'excerpt',
                'featured_image',
                'published_at',
            ]);

        // 6 PUBLIKASI RISET TERBARU

        $latestPublications = Publication::published()
            ->orderByRaw(
                'COALESCE(published_at, created_at) DESC'
            )
            ->orderByDesc('id')
            ->limit(6)
            ->get([
                'id',
                'title',
                'slug',
                'abstract',
                'authors',
                'cover_image',
                'publication_date',
            ]);

        // 6 PROJECT IT TERBARU

        $latestProjects = ItProject::published()
            ->orderByRaw(
                'COALESCE(published_at, created_at) DESC'
            )
            ->orderByDesc('id')
            ->limit(6)
            ->get([
                'id',
                'title',
                'slug',
                'excerpt',
                'thumbnail',
                'technologies',
                'client',
            ]);

        // 6 PROJECT TEKNOLOGI TERBARU

        $latestTechnologyProjects = ProjectTechnology::published()
            ->orderByRaw(
                'COALESCE(published_at, created_at) DESC'
            )
            ->orderByDesc('id')
            ->limit(6)
            ->get([
                'id',
                'title',
                'slug',
                'excerpt',
                'thumbnail',
                'technologies',
                'client',
                'location',
                'development_status',
                'published_at',
            ]);

        // NILAI PERUSAHAAN

        $companyValues = CompanyValue::active()
            ->orderBy('sort_order')
            ->limit(6)
            ->get([
                'title',
                'description',
                'icon',
            ]);

        // PENCAPAIAN PERUSAHAAN

        $achievements = Achievement::active()
            ->orderBy('sort_order')
            ->limit(6)
            ->get([
                'title',
                'description',
                'issuer',
                'image',
                'achieved_at',
            ]);

        // DIREKTUR UTAMA (UNTUK SECTION SAMBUTAN DI BERANDA)

        $executiveDirector = TeamMember::active()
            ->executiveDirector()
            ->orderBy('sort_order')
            ->first([
                'name',
                'position',
                'photo',
            ]);

        // MENGIRIM DATA KE FRONTEND

        return Inertia::render('Home', [

            'about' => $about,

            'executiveDirector' => $executiveDirector,

            'latestNews' => $latestNews,

            'latestPublications' => $latestPublications,

            'latestProjects' => $latestProjects,

            'latestTechnologyProjects' =>
                $latestTechnologyProjects,

            'companyValues' => $companyValues,

            'achievements' => $achievements,

        ]);
    }
}
