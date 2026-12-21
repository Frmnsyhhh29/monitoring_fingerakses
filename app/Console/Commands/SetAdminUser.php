<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class SetAdminUser extends Command
{
    protected $signature = 'finger:user';

    protected $description = 'Buat admin, atau ganti email dan password admin';

    public function handle(): int
    {
        // Aplikasi hanya punya satu admin. Lebih dari satu baris berarti data salah.
        if (User::query()->count() > 1) {
            $this->error('Tabel users berisi lebih dari satu baris. Hapus baris lain dulu, lalu jalankan perintah ini lagi.');

            return self::FAILURE;
        }

        $admin = User::query()->first();

        $email = trim((string) $this->ask('Email admin', $admin?->email));

        if (Validator::make(['email' => $email], ['email' => ['required', 'email']])->fails()) {
            $this->error('Email tidak valid.');

            return self::FAILURE;
        }

        // secret() tidak menampilkan password di layar dan tidak menyimpannya di history shell.
        $password = (string) $this->secret('Password');
        $confirmation = (string) $this->secret('Ulangi password');

        if ($password === '') {
            $this->error('Password tidak boleh kosong.');

            return self::FAILURE;
        }

        if ($password !== $confirmation) {
            $this->error('Password tidak sama.');

            return self::FAILURE;
        }

        if ($admin === null) {
            User::create([
                'name' => 'Admin',
                'email' => $email,
                'password' => $password,
            ]);

            $this->info('Admin dibuat.');

            return self::SUCCESS;
        }

        $passwordChanged = ! Hash::check($password, $admin->password);

        $admin->update([
            'email' => $email,
            'password' => $password,
        ]);

        $this->info('Admin diperbarui.');

        if ($passwordChanged) {
            // Session tersimpan di tabel sessions (SESSION_DRIVER=database).
            // Hapus semua baris, jadi semua browser wajib login ulang.
            DB::table('sessions')->delete();

            $this->info('Password berganti. Semua session dihapus.');
        }

        return self::SUCCESS;
    }
}
