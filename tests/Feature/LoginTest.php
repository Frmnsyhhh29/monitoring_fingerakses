<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_tanpa_session_redirect_ke_login(): void
    {
        $this->get('/')->assertRedirect('/login');
    }

    public function test_data_json_tanpa_session_mengembalikan_401(): void
    {
        $this->getJson('/finger-access/data')->assertUnauthorized();
    }

    public function test_stream_dan_export_tanpa_session_ditolak(): void
    {
        $this->get('/finger-access/stream')->assertRedirect('/login');
        $this->get('/finger-access/export')->assertRedirect('/login');
    }

    public function test_halaman_login_menampilkan_form(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Monitoring Finger Akses Unit 2');
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('Masuk');
    }

    public function test_health_check_up_terbuka_tanpa_session(): void
    {
        $this->get('/up')->assertOk();
    }
}
