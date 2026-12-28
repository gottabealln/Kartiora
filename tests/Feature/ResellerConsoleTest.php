<?php

namespace Tests\Feature;

use Tests\TestCase;

class ResellerConsoleTest extends TestCase
{
    public function test_authenticated_reseller_can_access_all_8_tabs_and_gateway(): void
    {
        $this->post('/cptr/login', [
            'action'   => 'login',
            'email'    => 'reseller@apexdigital.in',
            'password' => 'reseller123',
        ])->assertRedirect('/cptr/overview');

        foreach (['overview', 'customers', 'pricing', 'wallet', 'support', 'brand', 'marketing', 'staff'] as $tab) {
            $this->get('/cptr/' . $tab)
                ->assertStatus(200)
                ->assertSee('Apex Digital Commerce');
        }

        $this->get('/cptr/payment-gateway?recharge=1')
            ->assertStatus(200)
            ->assertSee('Wallet');
    }

    public function test_reseller_client_support_portal_renders_dynamic_theme(): void
    {
        $this->get('/cptr/client-support?code=KRT-RS-1001')
            ->assertStatus(200)
            ->assertSee('Apex Digital Commerce');
    }
}
