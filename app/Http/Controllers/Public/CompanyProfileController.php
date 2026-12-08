<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\CompanyValue;
use App\Models\OrganizationUnit;
use App\Models\Page;
use App\Models\ServiceDivision;
use App\Models\SiteSetting;
use App\Models\TeamMember;
use Inertia\Inertia;
use Inertia\Response;

class CompanyProfileController extends Controller
{
    /**
     * Halaman Layanan.
     */
    public function services(): Response
    {
        $divisions = ServiceDivision::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get([
                'id',
                'slug',
                'code',
                'short_label',
                'name',
                'summary',
                'image',
                'services',
                'highlights',
                'layout_variant',
            ]);

        return Inertia::render('Services', [
            'title' => 'Layanan',
            'divisions' => $divisions,
        ]);
    }

    /**
     * Halaman Visi dan Misi (membuka profil interaktif pada bagian Visi & Misi).
     */
    public function visionMission(): Response
    {
        return $this->renderOverview('visi-misi', 'Visi & Misi');
    }

    /**
     * Halaman Tujuan Perusahaan.
     */
    public function companyGoals(): Response
    {
        return $this->renderOverview('tujuan-perusahaan', 'Tujuan Perusahaan');
    }

    /**
     * Halaman Nilai Perusahaan.
     */
    public function companyValues(): Response
    {
        return $this->renderOverview('nilai-perusahaan', 'Nilai Perusahaan');
    }

    /**
     * Halaman Direktur Eksekutif.
     */
    public function executiveDirector(): Response
    {
        return $this->renderOverview('direktur-eksekutif', 'Direktur');
    }

    /**
     * Halaman Tim Ahli.
     */
    public function experts(): Response
    {
        return $this->renderOverview('tim-ahli', 'Tim Ahli');
    }

    /**
     * Halaman CV Lengkap Tim Ahli.
     */
    public function expertDetail(string $slug): Response
    {
        $expert = TeamMember::active()
            ->experts()
            ->where('slug', $slug)
            ->firstOrFail([
                'id',
                'name',
                'slug',
                'position',
                'expertise',
                'biography',
                'cv_data',
                'photo',
                'email',
                'linkedin_url',
            ]);

        return Inertia::render('Company/ExpertCv', [
            'title' => $expert->name,
            'expert' => $expert,
        ]);
    }

    /**
     * Halaman Struktur Organisasi.
     */
    public function organizationStructure(): Response
    {
        return $this->renderOverview('struktur-organisasi', 'Struktur Organisasi');
    }

    /**
     * Halaman Pencapaian Perusahaan.
     */
    public function achievements(): Response
    {
        return $this->renderOverview('pencapaian', 'Pencapaian');
    }

    /**
     * Merender satu halaman profil perusahaan interaktif
     * yang mencakup Visi & Misi hingga Pencapaian.
     */
    private function renderOverview(string $initialSection, string $title): Response
    {
        $pages = Page::published()
            ->whereIn('page_key', ['vision-mission', 'company-goals'])
            ->get([
                'id',
                'page_key',
                'title',
                'slug',
                'excerpt',
                'content',
                'featured_image',
                'seo_title',
                'seo_description',
                'published_at',
            ])
            ->keyBy('page_key');

        $directors = TeamMember::active()
            ->executiveDirector()
            ->orderBy('sort_order')
            ->get([
                'id',
                'name',
                'slug',
                'position',
                'expertise',
                'biography',
                'photo',
                'linkedin_url',
            ]);

        $experts = TeamMember::active()
            ->experts()
            ->orderBy('sort_order')
            ->get([
                'id',
                'name',
                'slug',
                'position',
                'expertise',
                'biography',
                'photo',
                'linkedin_url',
            ]);

        $units = OrganizationUnit::active()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'id',
                'parent_id',
                'name',
                'slug',
                'position',
                'leader_name',
                'description',
                'photo',
                'sort_order',
            ]);

        $values = CompanyValue::active()
            ->orderBy('sort_order')
            ->get([
                'id',
                'title',
                'slug',
                'description',
                'icon',
            ]);

        $achievements = Achievement::active()
            ->orderBy('sort_order')
            ->orderByDesc('achieved_at')
            ->get([
                'id',
                'title',
                'slug',
                'description',
                'issuer',
                'image',
                'achieved_at',
            ]);

        $companyValuesImage = SiteSetting::query()
            ->where('key', 'company_values_image')
            ->value('value');

        return Inertia::render('Company/ProfileOverview', [
            'title' => $title,
            'initialSection' => $initialSection,
            'visionMissionPage' => $pages->get('vision-mission'),
            'companyGoalsPage' => $pages->get('company-goals'),
            'companyValues' => $values,
            'companyValuesImage' => $companyValuesImage,
            'directors' => $directors,
            'experts' => $experts,
            'units' => $units,
            'achievements' => $achievements,
        ]);
    }
}
