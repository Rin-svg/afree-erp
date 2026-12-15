<?php

declare(strict_types=1);

namespace Tests\Feature;

use Afree\Base\Identity\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class BrandMarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_the_turning_brand_mark(): void
    {
        $loginPageResponse = $this->get(route('login'))->assertOk();

        $this->assertTurningBrandMarkIsPresent($loginPageResponse);
    }

    public function test_dashboard_shows_the_turning_brand_mark(): void
    {
        $dashboardResponse = $this->actingAs($this->createUser())->get(route('dashboard'))->assertOk();

        $this->assertTurningBrandMarkIsPresent($dashboardResponse);
        $dashboardResponse->assertSee('css/layout.css', escape: false);
        $dashboardResponse->assertSee('js/layout.js', escape: false);
    }

    public function test_pages_respect_the_content_security_policy(): void
    {
        $loginPageHtml = (string) $this->get(route('login'))->getContent();
        $dashboardHtml = (string) $this->actingAs($this->createUser())->get(route('dashboard'))->getContent();

        foreach ([$loginPageHtml, $dashboardHtml] as $pageHtml) {
            $this->assertStringNotContainsString('<style', $pageHtml);
            $this->assertStringNotContainsString(' style="', $pageHtml);
            $this->assertStringNotContainsString('<script>', $pageHtml);
        }
    }

    public function test_brand_mark_stylesheet_defines_the_turn_animation(): void
    {
        $brandMarkStylesheet = (string) file_get_contents(public_path('css/brand-mark.css'));

        $this->assertStringContainsString('@keyframes brand-mark-3d-turn', $brandMarkStylesheet);
        $this->assertStringContainsString('transform-style: preserve-3d', $brandMarkStylesheet);
    }

    /**
     * @param  TestResponse<Response>  $pageResponse
     */
    private function assertTurningBrandMarkIsPresent(TestResponse $pageResponse): void
    {
        $pageResponse
            ->assertSee('class="brand-mark-3d brand-mark-3d-large"', escape: false)
            ->assertSee('brand-mark-3d-face-front', escape: false);

        $head = Str::between((string) $pageResponse->getContent(), '<head>', '</head>');
        $this->assertStringContainsString('css/brand-mark.css', $head);
    }

    private function createUser(): User
    {
        $organizationId = (string) Str::uuid();
        DB::table('base_organizations')->insert([
            'id' => $organizationId,
            'name' => 'Organisation '.$organizationId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->create([
            'organization_id' => $organizationId,
            'name' => 'Brand Mark User',
            'email' => 'brand.'.Str::random(8).'@example.com',
            'password' => 'a-strong-password',
        ]);
    }
}
