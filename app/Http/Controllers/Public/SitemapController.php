<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\ItProject;
use App\Models\News;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\TeamMember;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $baseUrl = rtrim(config('app.url') ?: url('/'), '/');

        $staticPaths = [
            ['loc' => '/', 'changefreq' => 'daily', 'priority' => '1.0'],
            ['loc' => '/layanan', 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => '/publikasi', 'changefreq' => 'daily', 'priority' => '0.9'],
            ['loc' => '/berita', 'changefreq' => 'daily', 'priority' => '0.8'],
            ['loc' => '/project-it', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => '/project-teknologi', 'changefreq' => 'weekly', 'priority' => '0.8'],
            ['loc' => '/visi-misi', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => '/direktur-eksekutif', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => '/tim-ahli', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => '/struktur-organisasi', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => '/tujuan-perusahaan', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => '/nilai-perusahaan', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => '/pencapaian', 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => '/kontak', 'changefreq' => 'monthly', 'priority' => '0.8'],
        ];

        $urls = [];

        foreach ($staticPaths as $item) {
            $urls[] = [
                'loc' => $baseUrl . $item['loc'],
                'lastmod' => now()->toAtomString(),
                'changefreq' => $item['changefreq'],
                'priority' => $item['priority'],
            ];
        }

        $appendRecords = function ($records, string $prefix, string $changefreq, string $priority) use (&$urls, $baseUrl): void {
            foreach ($records as $record) {
                if (empty($record->slug)) {
                    continue;
                }
                $lastmod = $record->updated_at ?? $record->published_at ?? $record->created_at ?? now();
                $urls[] = [
                    'loc' => $baseUrl . $prefix . '/' . $record->slug,
                    'lastmod' => $lastmod->toAtomString(),
                    'changefreq' => $changefreq,
                    'priority' => $priority,
                ];
            }
        };

        $appendRecords(
            Publication::published()->orderByDesc('id')->get(['slug', 'updated_at', 'published_at', 'created_at']),
            '/publikasi',
            'weekly',
            '0.8'
        );
        $appendRecords(
            News::published()->orderByDesc('id')->get(['slug', 'updated_at', 'published_at', 'created_at']),
            '/berita',
            'weekly',
            '0.7'
        );
        $appendRecords(
            ItProject::published()->orderByDesc('id')->get(['slug', 'updated_at', 'published_at', 'created_at']),
            '/project-it',
            'monthly',
            '0.7'
        );
        $appendRecords(
            ProjectTechnology::published()->orderByDesc('id')->get(['slug', 'updated_at', 'published_at', 'created_at']),
            '/project-teknologi',
            'monthly',
            '0.7'
        );
        $appendRecords(
            TeamMember::active()->whereNotNull('slug')->get(['slug', 'updated_at', 'created_at']),
            '/tim-ahli',
            'monthly',
            '0.6'
        );

        $xml = view('sitemap', ['urls' => $urls])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
