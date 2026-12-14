<?php

use App\Http\Controllers\Public\CompanyProfileController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ItProjectController;
use App\Http\Controllers\Public\NewsController;
use App\Http\Controllers\Public\ProjectTechnologyController;
use App\Http\Controllers\Public\PublicationController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| BERANDA
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

/*
|--------------------------------------------------------------------------
| TENTANG KAMI
|--------------------------------------------------------------------------
*/

Route::get(
    '/layanan',
    [CompanyProfileController::class, 'services']
)->name('services');

/*
|--------------------------------------------------------------------------
| LAYANAN
|--------------------------------------------------------------------------
*/

Route::name('company.')->group(function () {

    Route::get(
        '/visi-misi',
        [CompanyProfileController::class, 'visionMission']
    )->name('vision-mission');

    Route::get(
        '/direktur-eksekutif',
        [CompanyProfileController::class, 'executiveDirector']
    )->name('executive-director');

    Route::get(
        '/tim-ahli',
        [CompanyProfileController::class, 'experts']
    )->name('experts');

    Route::get(
        '/tim-ahli/{slug}',
        [CompanyProfileController::class, 'expertDetail']
    )->name('experts.show');

    Route::get(
        '/struktur-organisasi',
        [CompanyProfileController::class, 'organizationStructure']
    )->name('organization-structure');

    Route::get(
        '/tujuan-perusahaan',
        [CompanyProfileController::class, 'companyGoals']
    )->name('company-goals');

    Route::get(
        '/nilai-perusahaan',
        [CompanyProfileController::class, 'companyValues']
    )->name('company-values');

    Route::get(
        '/pencapaian',
        [CompanyProfileController::class, 'achievements']
    )->name('achievements');

});

/*
|--------------------------------------------------------------------------
| BERITA
|--------------------------------------------------------------------------
*/

Route::prefix('berita')
    ->name('news.')
    ->group(function () {

        Route::get(
            '/',
            [NewsController::class, 'index']
        )->name('index');

        Route::get(
            '/{slug}',
            [NewsController::class, 'show']
        )->name('show');

    });

/*
|--------------------------------------------------------------------------
| PUBLIKASI RISET
|--------------------------------------------------------------------------
*/

Route::prefix('publikasi')
    ->name('publications.')
    ->group(function () {

        Route::get(
            '/',
            [PublicationController::class, 'index']
        )->name('index');

        Route::get(
            '/{slug}/unduh',
            [PublicationController::class, 'download']
        )->name('download');

        Route::get(
            '/{slug}',
            [PublicationController::class, 'show']
        )->name('show');

    });

/*
|--------------------------------------------------------------------------
| PROJECT IT
|--------------------------------------------------------------------------
*/

Route::prefix('project-it')
    ->name('projects.')
    ->group(function () {

        Route::get(
            '/',
            [ItProjectController::class, 'index']
        )->name('index');

        Route::get(
            '/{slug}',
            [ItProjectController::class, 'show']
        )->name('show');

    });

/*
|--------------------------------------------------------------------------
| PROJECT TEKNOLOGI
|--------------------------------------------------------------------------
*/

Route::prefix('project-teknologi')
    ->name('technology-projects.')
    ->group(function () {

        Route::get(
            '/',
            [ProjectTechnologyController::class, 'index']
        )->name('index');

        Route::get(
            '/{slug}',
            [ProjectTechnologyController::class, 'show']
        )->name('show');

    });

/*
|--------------------------------------------------------------------------
| KONTAK
|--------------------------------------------------------------------------
*/

Route::prefix('kontak')
    ->name('contact.')
    ->group(function () {

        Route::get(
            '/',
            [ContactController::class, 'index']
        )->name('index');

        Route::post(
            '/',
            [ContactController::class, 'store']
        )
            ->middleware('throttle:5,1')
            ->name('store');

    });

/*
|--------------------------------------------------------------------------
| GLOBAL SEARCH
|--------------------------------------------------------------------------
*/

Route::get(
    '/search',
    [SearchController::class, 'index']
)
    ->middleware('throttle:60,1')
    ->name('search.index');

/*
|--------------------------------------------------------------------------
| SITEMAP XML
|--------------------------------------------------------------------------
*/

Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap');
