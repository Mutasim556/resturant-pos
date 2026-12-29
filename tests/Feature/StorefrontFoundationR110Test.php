<?php

namespace Tests\Feature;

use Tests\TestCase;

class StorefrontFoundationR110Test extends TestCase
{
    public function test_fixture_a_public_menu_endpoint_returns_allow_listed_data(): void
    {
        $res = $this->getJson('/api/public/branches/southampton/menu');
        $res->assertStatus(200)
            ->assertJsonPath('branch.branch_code', 'SNG-SOTON-01')
            ->assertJsonPath('dev_preview', true)
            ->assertJsonPath('robots', 'noindex, nofollow');

        $items = $res->json('items');
        $this->assertNotEmpty($items);
        $this->assertArrayNotHasKey('cost_pence', $items[0]);
        $this->assertArrayNotHasKey('margin_percent', $items[0]);
        $this->assertSame('UNVERIFIED_SNAP', $items[0]['allergen_status']);
    }

    public function test_fixture_b_public_branches_and_404_on_unknown_branch(): void
    {
        $this->getJson('/api/public/branches')
            ->assertStatus(200)
            ->assertJsonPath('branches.0.branch_code', 'SNG-SOTON-01');

        $this->getJson('/api/public/branches/non-existent-branch/menu')
            ->assertStatus(404);

        $this->get('/menu/non-existent-branch')
            ->assertStatus(404);
    }

    public function test_fixture_c_d_public_storefront_page_renders_200(): void
    {
        $this->get('/menu')->assertStatus(200);
        $this->get('/menu/southampton')->assertStatus(200);
    }
}
