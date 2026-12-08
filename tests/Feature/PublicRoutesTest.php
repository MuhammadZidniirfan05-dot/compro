<?php

namespace Tests\Feature;

use App\Models\Achievement;
use App\Models\CompanyValue;
use App\Models\ContactMessage;
use App\Models\ItProject;
use App\Models\News;
use App\Models\OrganizationUnit;
use App\Models\Page;
use App\Models\ProjectTechnology;
use App\Models\Publication;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicRoutesTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthor(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ])->save();

        return $user;
    }

    public function test_all_static_and_listing_public_routes_return_200(): void
    {
        $routes = [
            '/',
            '/visi-misi',
            '/direktur-eksekutif',
            '/tim-ahli',
            '/struktur-organisasi',
            '/tujuan-perusahaan',
            '/nilai-perusahaan',
            '/pencapaian',
            '/berita',
            '/publikasi',
            '/project-it',
            '/project-teknologi',
            '/kontak',
            '/search',
            '/search?q=batani',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertOk();
        }
    }

    public function test_expert_cv_detail_route_displays_active_expert_and_hides_inactive(): void
    {
        $active = \App\Models\TeamMember::query()->create([
            'name' => 'Dr. Uji Ahli, M.T.',
            'slug' => 'dr-uji-ahli',
            'member_type' => 'expert',
            'position' => 'Tenaga Ahli',
            'expertise' => 'Teknik Industri',
            'biography' => '<p>Ringkasan uji.</p>',
            'cv_data' => [
                'institution' => 'UNISSULA',
                'education' => [
                    ['degree' => 'S3', 'institution' => 'ITS', 'period' => '2024', 'field' => 'Teknik Industri'],
                ],
            ],
            'is_active' => true,
        ]);

        $inactive = \App\Models\TeamMember::query()->create([
            'name' => 'Nonaktif Ahli',
            'slug' => 'nonaktif-ahli',
            'member_type' => 'expert',
            'position' => 'Tenaga Ahli',
            'is_active' => false,
        ]);

        $this->get("/tim-ahli/{$active->slug}")->assertOk();
        $this->get("/tim-ahli/{$inactive->slug}")->assertNotFound();
    }

    public function test_news_detail_increments_views_and_hides_drafts(): void
    {
        $author = $this->createAuthor();

        $published = News::create([
            'user_id' => $author->id,
            'title' => 'Berita Publikasi Uji',
            'slug' => 'berita-publikasi-uji',
            'excerpt' => 'Ringkasan berita uji.',
            'content' => '<p>Isi berita uji.</p>',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $draft = News::create([
            'user_id' => $author->id,
            'title' => 'Berita Draft',
            'slug' => 'berita-draft',
            'excerpt' => 'Draft.',
            'content' => '<p>Draft.</p>',
            'status' => 'draft',
        ]);

        $this->get('/berita/' . $published->slug)->assertOk();
        $this->assertSame(1, $published->fresh()->views_count);

        $this->get('/berita/' . $draft->slug)->assertNotFound();
    }

    public function test_publication_detail_and_pdf_download_flow(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('publications/documents/riset-uji.pdf', '%PDF-1.4 test content');

        $author = $this->createAuthor();

        $publication = Publication::create([
            'user_id' => $author->id,
            'title' => 'Riset Pertanian Cerdas',
            'slug' => 'riset-pertanian-cerdas',
            'abstract' => 'Abstrak riset.',
            'content' => '<p>Konten riset.</p>',
            'authors' => 'Tim Riset BATANI',
            'document_path' => 'publications/documents/riset-uji.pdf',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $this->get('/publikasi/' . $publication->slug)->assertOk();
        $this->assertSame(1, $publication->fresh()->views_count);

        $download = $this->get('/publikasi/' . $publication->slug . '/unduh');
        $download->assertOk();
        $download->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame(1, $publication->fresh()->downloads_count);
    }

    public function test_it_project_and_technology_project_detail_routes(): void
    {
        $author = $this->createAuthor();

        $itProject = ItProject::create([
            'user_id' => $author->id,
            'title' => 'Sistem Monitoring Lahan',
            'slug' => 'sistem-monitoring-lahan',
            'excerpt' => 'Ringkasan proyek IT.',
            'description' => '<p>Deskripsi proyek IT.</p>',
            'technologies' => ['Laravel', 'Vue'],
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $techProject = ProjectTechnology::create([
            'user_id' => $author->id,
            'title' => 'Sensor IoT Irigasi',
            'slug' => 'sensor-iot-irigasi',
            'excerpt' => 'Ringkasan teknologi.',
            'description' => '<p>Deskripsi teknologi.</p>',
            'specifications' => '<p>Spesifikasi sensor.</p>',
            'technologies' => ['ESP32', 'LoRaWAN'],
            'development_status' => 'deployed',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $this->get('/project-it/' . $itProject->slug)->assertOk();
        $this->get('/project-teknologi/' . $techProject->slug)->assertOk();
        $this->assertSame(1, $techProject->fresh()->views_count);
    }

    public function test_contact_form_validation_and_submission(): void
    {
        $this->post('/kontak', [])->assertSessionHasErrors([
            'name',
            'email',
            'subject',
            'message',
        ]);

        $response = $this->from('/kontak')->post('/kontak', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '08123456789',
            'subject' => 'Permintaan Kerja Sama',
            'message' => 'Halo tim BATANI, kami tertarik berkolaborasi di bidang teknologi pertanian.',
        ]);

        $response->assertRedirect('/kontak');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('contact_messages', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'subject' => 'Permintaan Kerja Sama',
            'status' => 'new',
        ]);
    }

    public function test_global_search_rejects_overlong_query_and_finds_published_content(): void
    {
        $author = $this->createAuthor();

        News::create([
            'user_id' => $author->id,
            'title' => 'Inovasi Hidroponik BATANI',
            'slug' => 'inovasi-hidroponik-batani',
            'excerpt' => 'Hidroponik modern.',
            'content' => '<p>Konten hidroponik.</p>',
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);

        $this->get('/search?q=' . str_repeat('a', 101))->assertStatus(422);
        $this->get('/search?q=Hidroponik')->assertOk();
    }

    public function test_html_content_observer_sanitizes_dangerous_markup(): void
    {
        $author = $this->createAuthor();

        $news = News::create([
            'user_id' => $author->id,
            'title' => 'Uji Sanitasi HTML',
            'slug' => 'uji-sanitasi-html',
            'excerpt' => 'Ringkasan.',
            'content' => '<p>Aman</p><script>alert(1)</script><iframe src="https://evil.test"></iframe><a href="https://example.com">Link</a>',
            'status' => 'draft',
        ]);

        $this->assertStringContainsString('<p>Aman</p>', $news->content);
        $this->assertStringNotContainsString('<script>', $news->content);
        $this->assertStringNotContainsString('<iframe', $news->content);
        $this->assertStringContainsString('rel="noopener noreferrer"', $news->content);
    }
}
