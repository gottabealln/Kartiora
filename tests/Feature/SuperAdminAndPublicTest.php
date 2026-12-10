<?php

namespace Tests\Feature;

use Tests\TestCase;

class SuperAdminAndPublicTest extends TestCase
{
    public function test_all_9_superadmin_sections_render_200(): void
    {
        $this->post('/superadmin/login', [
            'email'    => 'admin@smartb.com',
            'password' => 'superadmin123',
        ])->assertRedirect('/superadmin/overview');

        foreach (['overview', 'sellers', 'onboard', 'resellers', 'wallets', 'payments', 'pricing', 'messages', 'activity'] as $section) {
            $this->get('/superadmin/' . $section)
                ->assertStatus(200)
                ->assertSee('Super Admin');
        }
    }

    public function test_public_marketing_pages_and_legacy_301_redirects(): void
    {
        $this->get('/pricing')->assertStatus(200)->assertSee('Explorer');
        $this->get('/features')->assertStatus(200);
        $this->get('/how-it-works')->assertStatus(200);
        $this->get('/faq')->assertStatus(200);

        $this->get('/pricing.php')->assertStatus(301)->assertRedirect('/pricing');
        $this->get('/index.php?store=nordiccraft')->assertStatus(301)->assertRedirect('/store/nordiccraft');
    }
}
