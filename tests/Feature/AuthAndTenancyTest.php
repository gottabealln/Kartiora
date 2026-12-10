<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthAndTenancyTest extends TestCase
{
    public function test_protected_consoles_redirect_guests_to_respective_logins(): void
    {
        $this->get('/admin/store')->assertRedirect('/login');
        $this->get('/reseller/overview')->assertRedirect('/reseller/login');
        $this->get('/superadmin/overview')->assertRedirect('/superadmin/login');
    }

    public function test_admin_demo_preview_is_accessible_without_login(): void
    {
        $this->get('/admin/store?preview=demo')
            ->assertStatus(200)
            ->assertSee('Admin Demo Preview')
            ->assertSee('Aura Craft Bakery');
    }

    public function test_seller_guard_login_and_isolation(): void
    {
        $this->post('/login', [
            'action'   => 'login',
            'email'    => 'seller@nordiccraft.com',
            'password' => 'password123',
        ])->assertRedirect('/admin/store');

        $this->get('/admin/store')
            ->assertStatus(200)
            ->assertSee('Nordic Craft Studio');

        // Seller cannot access Super Admin or Reseller consoles
        $this->get('/superadmin/overview')->assertRedirect('/superadmin/login');
        $this->get('/reseller/overview')->assertRedirect('/reseller/login');

        $this->get('/logout')->assertRedirect('/login');
        $this->get('/admin/store')->assertRedirect('/login');
    }

    public function test_reseller_guard_login_and_tenant_scoping(): void
    {
        $this->post('/reseller/login', [
            'action'   => 'login',
            'email'    => 'reseller@apexdigital.in',
            'password' => 'reseller123',
        ])->assertRedirect('/reseller/overview');

        $this->get('/reseller/overview')
            ->assertStatus(200)
            ->assertSee('Apex Digital Commerce')
            ->assertSee('KRT-RS-1001');

        // Reseller cannot access Super Admin
        $this->get('/superadmin/overview')->assertRedirect('/superadmin/login');

        $this->get('/reseller/logout')->assertRedirect('/reseller/login');
        $this->get('/reseller/overview')->assertRedirect('/reseller/login');
    }

    public function test_superadmin_login_and_impersonation_roundtrips(): void
    {
        $this->post('/superadmin/login', [
            'email'    => 'admin@smartb.com',
            'password' => 'superadmin123',
        ])->assertRedirect('/superadmin/overview');

        $this->get('/superadmin/overview')
            ->assertStatus(200)
            ->assertSee('Monthly Recurring Revenue');

        // 1. Impersonate Seller #1 & Exit
        $this->get('/superadmin/sellers?impersonate_vendor=1')
            ->assertRedirect('/admin/store');

        $this->get('/admin/store')
            ->assertStatus(200)
            ->assertSee('Super Admin Mode')
            ->assertSee('Back to Super Admin');

        $this->get('/superadmin/overview?exit_impersonate=1')
            ->assertRedirect('/superadmin/sellers');

        // 2. Impersonate Reseller #1 & Exit
        $this->get('/superadmin/resellers?impersonate_reseller=1')
            ->assertRedirect('/reseller/overview');

        $this->get('/reseller/overview')
            ->assertStatus(200)
            ->assertSee('Super Admin Support Mode')
            ->assertSee('Back to Super Admin');

        $this->get('/superadmin/resellers?exit_impersonate_reseller=1')
            ->assertRedirect('/superadmin/resellers');

        $this->get('/superadmin/logout')->assertRedirect('/superadmin/login');
    }

    public function test_partner_white_label_portal_renders_dynamic_palette_and_logs_in(): void
    {
        $this->get('/partner/apex-digital-commerce')
            ->assertStatus(200)
            ->assertSee('Apex Digital Commerce')
            ->assertSee('--rp-primary:');

        $this->post('/partner/apex-digital-commerce', [
            'action'   => 'login',
            'email'    => 'reseller@apexdigital.in',
            'password' => 'reseller123',
        ])->assertRedirect('/reseller/overview');
    }
}
