<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Login sebagai admin untuk test yang memanggil route yang dilindungi.
     */
    protected function loginAsAdmin(): User
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin);

        return $admin;
    }

    /**
     * Buat baris admin di tabel users.
     */
    protected function makeAdmin(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }
}
