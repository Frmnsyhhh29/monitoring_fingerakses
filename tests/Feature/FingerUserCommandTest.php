<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FingerUserCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_finger_user_membuat_admin_jika_belum_ada(): void
    {
        $this->artisan('finger:user')
            ->expectsQuestion('Email admin', 'admin@example.com')
            ->expectsQuestion('Password', 'rahasia-baru')
            ->expectsQuestion('Ulangi password', 'rahasia-baru')
            ->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseMissing('users', ['password' => 'rahasia-baru']);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-baru',
        ])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_finger_user_mengganti_admin_yang_ada_tanpa_membuat_admin_kedua(): void
    {
        $admin = User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'rahasia-lama',
        ]);

        $this->artisan('finger:user')
            ->expectsQuestion('Email admin', 'baru@example.com')
            ->expectsQuestion('Password', 'rahasia-baru')
            ->expectsQuestion('Ulangi password', 'rahasia-baru')
            ->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'email' => 'baru@example.com']);

        $this->from('/login')->post('/login', [
            'email' => 'lama@example.com',
            'password' => 'rahasia-lama',
        ])->assertRedirect('/login');
        $this->assertGuest();

        $this->post('/login', [
            'email' => 'baru@example.com',
            'password' => 'rahasia-baru',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($admin->fresh());
    }

    public function test_finger_user_menghapus_semua_session_saat_password_berganti(): void
    {
        $this->useDatabaseSessions();

        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'rahasia-lama',
        ]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'rahasia-lama',
        ])->assertRedirect('/');
        $sessionId = $this->app['session']->getId();

        // Browser dengan cookie session ini masih diterima sebelum password berganti.
        $this->getAsBrowser('/', $sessionId)->assertOk();

        $this->artisan('finger:user')
            ->expectsQuestion('Email admin', 'admin@example.com')
            ->expectsQuestion('Password', 'rahasia-baru')
            ->expectsQuestion('Ulangi password', 'rahasia-baru')
            ->assertSuccessful();

        $this->getAsBrowser('/', $sessionId)->assertRedirect('/login');
    }

    public function test_finger_user_menolak_password_yang_tidak_sama(): void
    {
        $this->artisan('finger:user')
            ->expectsQuestion('Email admin', 'admin@example.com')
            ->expectsQuestion('Password', 'rahasia-baru')
            ->expectsQuestion('Ulangi password', 'rahasia-lain')
            ->expectsOutput('Password tidak sama.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_finger_user_menolak_password_kosong(): void
    {
        $this->artisan('finger:user')
            ->expectsQuestion('Email admin', 'admin@example.com')
            ->expectsQuestion('Password', '')
            ->expectsQuestion('Ulangi password', '')
            ->expectsOutput('Password tidak boleh kosong.')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_finger_user_gagal_jika_ada_lebih_dari_satu_baris_admin(): void
    {
        User::factory()->count(2)->create();

        $this->artisan('finger:user')->assertFailed();

        $this->assertDatabaseCount('users', 2);
    }

    /**
     * Pakai driver session database, sama dengan produksi.
     */
    private function useDatabaseSessions(): void
    {
        config(['session.driver' => 'database']);
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
    }

    /**
     * Kirim request seperti browser yang hanya membawa cookie session.
     * State session dan auth di memori test dihapus dulu, jadi server wajib membaca session dari tabel.
     */
    private function getAsBrowser(string $uri, string $sessionId)
    {
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        $this->app['auth']->forgetGuards();

        return $this->withCookie(config('session.cookie'), $sessionId)->get($uri);
    }
}
