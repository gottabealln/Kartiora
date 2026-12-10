<?php

namespace Tests\Feature;

use Tests\TestCase;

class SellerAdminTest extends TestCase
{
    public function test_all_9_admin_demo_tabs_render_200(): void
    {
        foreach (['store', 'products', 'categories', 'orders', 'payments', 'loyalty', 'analytics', 'notifications', 'support'] as $tab) {
            $this->get('/admin/' . $tab . '?preview=demo')
                ->assertStatus(200)
                ->assertSee('Admin Demo Preview');
        }
    }

    public function test_authenticated_seller_can_access_all_9_tabs_and_vapid_key(): void
    {
        $this->post('/login', [
            'action'   => 'login',
            'email'    => 'seller@nordiccraft.com',
            'password' => 'password123',
        ])->assertRedirect('/admin/store');

        foreach (['store', 'products', 'categories', 'orders', 'payments', 'loyalty', 'analytics', 'notifications', 'support'] as $tab) {
            $this->get('/admin/' . $tab)->assertStatus(200);
        }

        // Verify reused VAPID public key endpoint
        $this->getJson('/api/notifications.php?action=vapid_public_key')
            ->assertStatus(200)
            ->assertJson(['ok' => true]);
    }

    public function test_demo_builder_page_and_launch_preview(): void
    {
        $this->get('/demo-builder')
            ->assertStatus(200)
            ->assertSee('Preview Your Store for Free');

        $this->postJson('/demo-builder?action=launch_preview', [
            'name'    => 'Test Bakery',
            'slug'    => 'testbakery',
            'type'    => 'Bakery',
            'primary' => '#003B95',
            'accent'  => '#FF7A00',
            'target'  => 'admin',
        ])->assertStatus(200)
          ->assertJson(['ok' => true, 'url' => '/admin/store?preview=demo']);
    }
}
