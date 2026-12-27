<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HasanPortfolioTest extends TestCase
{
    use RefreshDatabase;

    public function test_portfolio_and_resume_pages_render_with_seo_metadata(): void
    {
        $response = $this->get('/hasan-arofid');
        $response->assertOk()
            ->assertSee('Akhmad Hasan Arofid | Senior Full-Stack Engineer', false)
            ->assertSee('https://synbarra.com/hasan-arofid', false)
            ->assertSee('"@type":"Person"', false);

        $this->get('/hasan-arofid/resume')->assertOk();
    }

    public function test_case_study_routes_render_and_reject_unknown_slug(): void
    {
        foreach (['invoicerapi', 'synbarra-speak', 'amtech-ev', 'synbarra-platform'] as $slug) {
            $this->get("/hasan-arofid/projects/{$slug}")->assertOk();
        }

        $this->get('/hasan-arofid/projects/non-existent-project')->assertNotFound();
    }
}
