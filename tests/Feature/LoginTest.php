<?php

namespace Tests\Feature;

use App\Models\User;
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
        $this->get('/finger-access/stream')->assertUnauthorized();
        $this->get('/finger-access/export')->assertRedirect('/login');
    }

    public function test_login_setelah_stream_ditolak_kembali_ke_dashboard(): void
    {
        $this->makeAdmin();

        // EventSource menyambung ulang ke stream saat session sudah berakhir.
        $this->get('/finger-access/stream', ['Accept' => 'text/event-stream'])->assertUnauthorized();

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-benar',
        ])->assertRedirect('/');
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

    public function test_login_berhasil_redirect_ke_dashboard(): void
    {
        $admin = $this->makeAdmin();

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-benar',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_berhasil_kembali_ke_halaman_yang_diminta(): void
    {
        $this->makeAdmin();

        $this->get('/finger-access/export')->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-benar',
        ]);

        $response->assertRedirect('/finger-access/export');
    }

    public function test_login_gagal_memberi_pesan_sama_untuk_email_salah_dan_password_salah(): void
    {
        $this->makeAdmin();

        $attempts = [
            ['email' => 'salah@example.com', 'password' => 'rahasia-benar'],
            ['email' => 'admin@example.com', 'password' => 'password-salah'],
        ];

        foreach ($attempts as $credentials) {
            $response = $this->from('/login')->post('/login', $credentials);

            $response->assertRedirect('/login');
            $this->assertGuest();

            $this->get('/login')->assertSee('Email atau password salah.');
        }
    }

    public function test_percobaan_gagal_keenam_dalam_satu_menit_ditolak(): void
    {
        $this->makeAdmin();

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'admin@example.com',
                'password' => 'password-salah',
            ])->assertRedirect('/login');
        }

        $this->get('/login')->assertSee('Email atau password salah.');

        // Percobaan ke-6 memakai password benar. Rate limit tetap menolak.
        $this->from('/login')->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-benar',
        ])->assertRedirect('/login');

        $this->assertGuest();
        $page = $this->get('/login')->getContent();
        $this->assertMatchesRegularExpression('/Terlalu banyak percobaan\. Coba lagi dalam \d+ detik\./', $page);
    }

    public function test_logout_mengakhiri_session(): void
    {
        $this->makeAdmin();

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-benar',
        ])->assertRedirect('/');
        $this->get('/')->assertOk();

        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
    }

    public function test_logout_hanya_menerima_post(): void
    {
        $this->loginAsAdmin();

        $this->get('/logout')->assertMethodNotAllowed();
    }

    public function test_dashboard_punya_tombol_keluar_dengan_csrf(): void
    {
        $this->loginAsAdmin();

        $response = $this->get('/');

        $response->assertSee('action="'.route('logout').'"', false);
        $response->assertSee('name="_token"', false);
        $response->assertSee('Keluar');
    }

    public function test_dashboard_memuat_url_login_untuk_polling_401(): void
    {
        $this->loginAsAdmin();

        $response = $this->get('/');

        $response->assertSee('var loginUrl = "'.route('login').'"', false);
    }

    public function test_health_check_up_terbuka_tanpa_session(): void
    {
        $this->get('/up')->assertOk();
    }

    protected function makeAdmin(array $attributes = []): User
    {
        return parent::makeAdmin($attributes + [
            'email' => 'admin@example.com',
            'password' => 'rahasia-benar',
        ]);
    }
}
