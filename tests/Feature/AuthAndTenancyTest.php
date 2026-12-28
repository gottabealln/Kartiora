<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthAndTenancyTest extends TestCase
{
    public function test_protected_consoles_redirect_guests_to_respective_logins(): void
    {
        $this->get('/admin/store')->assertRedirect('/login');
        $this->get('/cptr/overview')->assertRedirect('/cptr/login');
        $this->get('/sadm012/overview')->assertRedirect('/sadm012/login');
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
        $this->get('/sadm012/overview')->assertRedirect('/sadm012/login');
        $this->get('/cptr/overview')->assertRedirect('/cptr/login');

        $this->get('/logout')->assertRedirect('/login');
        $this->get('/admin/store')->assertRedirect('/login');
    }

    public function test_reseller_guard_login_and_tenant_scoping(): void
    {
        $this->post('/cptr/login', [
            'action'   => 'login',
            'email'    => 'reseller@apexdigital.in',
            'password' => 'reseller123',
        ])->assertRedirect('/cptr/overview');

        $this->get('/cptr/overview')
            ->assertStatus(200)
            ->assertSee('Apex Digital Commerce')
            ->assertSee('KRT-RS-1001');

        // Reseller cannot access Super Admin
        $this->get('/sadm012/overview')->assertRedirect('/sadm012/login');

        $this->get('/cptr/logout')->assertRedirect('/cptr/login');
        $this->get('/cptr/overview')->assertRedirect('/cptr/login');
    }

    public function test_superadmin_login_and_impersonation_roundtrips(): void
    {
        $this->post('/sadm012/login', [
            'email'    => 'admin@smartb.com',
            'password' => 'superadmin123',
        ])->assertRedirect('/sadm012/overview');

        $this->get('/sadm012/overview')
            ->assertStatus(200)
            ->assertSee('Monthly Recurring Revenue');

        // 1. Impersonate Seller #1 & Exit
        $this->get('/sadm012/sellers?impersonate_vendor=1')
            ->assertRedirect('/admin/store');

        $this->get('/admin/store')
            ->assertStatus(200)
            ->assertSee('Super Admin Mode')
            ->assertSee('Back to Super Admin');

        $this->get('/sadm012/overview?exit_impersonate=1')
            ->assertRedirect('/sadm012/sellers');

        // 2. Impersonate Reseller #1 & Exit
        $this->get('/sadm012/resellers?impersonate_reseller=1')
            ->assertRedirect('/cptr/overview');

        $this->get('/cptr/overview')
            ->assertStatus(200)
            ->assertSee('Super Admin Support Mode')
            ->assertSee('Back to Super Admin');

        $this->get('/sadm012/resellers?exit_impersonate_reseller=1')
            ->assertRedirect('/sadm012/resellers');

        $this->get('/sadm012/logout')->assertRedirect('/sadm012/login');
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
        ])->assertRedirect('/cptr/overview');
    }
}
