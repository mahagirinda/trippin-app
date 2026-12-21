<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_privacy_policy_page_is_publicly_accessible_and_contains_google_oauth_disclosures(): void
    {
        $this->get('/privacy-policy')
            ->assertOk()
            ->assertSee('Kebijakan Privasi (Privacy Policy)')
            ->assertSee('https://trippin.web.id')
            ->assertSee('Google OAuth 2.0')
            ->assertSee('Google API Services User Data Policy')
            ->assertSee(route('legal.terms'), false);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/privacy-policy')
            ->assertOk();
    }

    public function test_terms_of_service_page_is_publicly_accessible(): void
    {
        $this->get('/terms-of-service')
            ->assertOk()
            ->assertSee('Ketentuan Layanan (Terms of Service)')
            ->assertSee('https://trippin.web.id')
            ->assertSee('Google OAuth 2.0')
            ->assertSee(route('legal.privacy'), false);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/terms-of-service')
            ->assertOk();
    }

    public function test_homepage_and_auth_pages_link_to_privacy_policy_and_terms_of_service(): void
    {
        foreach (['/', '/login', '/register'] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertSee(route('legal.privacy'), false)
                ->assertSee(route('legal.terms'), false);
        }
    }
}
