<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilamentAdminAccessTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, bool $active = true): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => $role,
            'is_active' => $active,
        ])->save();

        return $user;
    }

    public function test_guest_is_redirected_to_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    public function test_super_admin_can_access_all_filament_resources_and_pages(): void
    {
        $superAdmin = $this->makeUser(User::ROLE_SUPER_ADMIN);

        $routes = [
            '/admin',
            '/admin/company-values',
            '/admin/contact-messages',
            '/admin/it-projects',
            '/admin/media',
            '/admin/news',
            '/admin/organization-units',
            '/admin/pages',
            '/admin/visi-misi',
            '/admin/tujuan-perusahaan',
            '/admin/nilai-perusahaan',
            '/admin/project-technologies',
            '/admin/publications',
            '/admin/service-divisions',
            '/admin/site-settings',
            '/admin/social-links',
            '/admin/social-media-connections',
            '/admin/team-members',
            '/admin/users',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($superAdmin)
                ->get($uri)
                ->assertOk();
        }
    }

    public function test_super_admin_can_access_company_direct_pages_and_edit_vision_mission(): void
    {
        $superAdmin = $this->makeUser(User::ROLE_SUPER_ADMIN);

        \App\Models\Page::query()->create([
            'page_key' => 'vision-mission',
            'title' => 'Visi dan Misi',
            'slug' => 'visi-misi',
            'status' => 'published',
            'published_at' => now(),
            'content' => json_encode([
                'vision' => 'Visi uji',
                'missions' => [
                    ['code' => '01', 'icon' => 'experts', 'title' => 'Misi 1', 'description' => 'Desc 1'],
                ],
            ]),
        ]);

        $this->actingAs($superAdmin)->get('/admin/pages/visi-misi/edit')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/visi-misi')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/tujuan-perusahaan')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/nilai-perusahaan')->assertOk();
    }

    public function test_editor_can_access_content_resources_but_is_forbidden_from_admin_only_resources(): void
    {
        $editor = $this->makeUser(User::ROLE_EDITOR);

        $allowed = [
            '/admin',
            '/admin/news',
            '/admin/publications',
            '/admin/it-projects',
            '/admin/project-technologies',
            '/admin/pages',
            '/admin/visi-misi',
            '/admin/tujuan-perusahaan',
            '/admin/nilai-perusahaan',
            '/admin/media',
        ];

        foreach ($allowed as $uri) {
            $this->actingAs($editor)->get($uri)->assertOk();
        }

        $forbidden = [
            '/admin/users',
            '/admin/site-settings',
            '/admin/social-links',
            '/admin/contact-messages',
            '/admin/social-media-connections',
        ];

        foreach ($forbidden as $uri) {
            $this->actingAs($editor)->get($uri)->assertForbidden();
        }
    }

    public function test_regular_user_and_inactive_admin_cannot_access_panel(): void
    {
        $regularUser = $this->makeUser(User::ROLE_USER);
        $inactiveAdmin = $this->makeUser(User::ROLE_SUPER_ADMIN, false);

        $this->actingAs($regularUser)->get('/admin')->assertForbidden();
        $this->actingAs($inactiveAdmin)->get('/admin')->assertForbidden();
    }
}
