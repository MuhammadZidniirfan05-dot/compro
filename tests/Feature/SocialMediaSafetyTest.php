<?php

namespace Tests\Feature;

use App\Services\SocialMedia\MetaApiException;
use App\Services\SocialMedia\SocialMediaRuntimeSafetyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SocialMediaSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_runtime_safety_blocks_publishing_when_switch_is_disabled(): void
    {
        config()->set('social_media.publishing.enabled', false);

        $safety = app(SocialMediaRuntimeSafetyService::class);

        $this->expectException(MetaApiException::class);

        $safety->assertPublishingEnabled();
    }

    public function test_readiness_audit_command_executes_cleanly(): void
    {
        $this->artisan('social-media:audit-readiness')
            ->expectsOutputToContain('BATANI — Social Media Readiness Audit');
    }
}
