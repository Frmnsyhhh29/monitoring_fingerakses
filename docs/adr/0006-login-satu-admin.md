# 0006. Login dengan satu admin, session 1 bulan

- **Status:** Diterima
- **Tanggal:** 2026-12-21

## Konteks

Aplikasi akan terbuka ke internet. Sebelumnya semua halaman terbuka tanpa login. Siapa pun
bisa melihat dashboard, IP perangkat, dan export CSV.

Aplikasi ini tugas akhir. Pemiliknya butuh login yang sederhana. Hanya satu orang memakai
aplikasi. Dashboard bisa tampil terus di satu monitor tanpa orang yang aktif memakainya.

## Keputusan

1. Aplikasi punya tepat satu **admin**. Admin disimpan sebagai satu baris di tabel `users`.
   Password disimpan sebagai hash.
2. Admin login di halaman `/login` dengan email dan password. Laravel menyimpan session di
   cookie. Tidak ada registrasi, "remember me", atau "lupa password".
3. Semua route butuh login: `/`, `/finger-access/data`, `/finger-access/stream`,
   `/finger-access/export`. Hanya `/up` tetap terbuka untuk health check.
4. `SESSION_LIFETIME` = 1 bulan. Batas ini adalah batas idle. Stream SSE terus memperbarui
   session, jadi monitor yang terbuka terus tidak pernah logout sendiri.
5. Login gagal dibatasi 5 kali per menit per IP. Pesan error sama untuk email salah dan
   password salah.
6. `php artisan finger:user` membuat admin atau mengganti password admin. Perintah tidak
   pernah membuat admin kedua. Saat password berganti, semua session dihapus.
7. Jika session berakhir saat dashboard terbuka, maka dashboard mengarahkan browser ke
   `/login`.

Opsi yang ditolak:

- **HTTP Basic Auth** (Laravel atau nginx): tidak punya logout nyata.
- **Kredensial di `.env`**: ganti password butuh restart, dan butuh guard kustom.
- **Bypass login untuk IP kantor**: header `X-Forwarded-For` bisa dipalsukan jika trusted
  proxy salah diatur.
- **Admin otomatis dari `.env` saat deploy**: password tersimpan sebagai teks biasa.

## Konsekuensi

- **HTTPS di luar ruang lingkup keputusan ini.** Tanpa HTTPS, password dan cookie session
  lewat internet sebagai teks biasa. Pasang TLS di depan aplikasi sebelum aplikasi terbuka
  ke internet.
- Setelah deploy pertama, admin belum ada. Jalankan
  `docker compose exec app php artisan finger:user` satu kali.
- Session yang dicuri berlaku sampai 1 bulan. Ganti password untuk menghapus semua session.
- `EventSource` tidak bisa membaca status `401`. Dashboard mendeteksi session berakhir
  lewat fallback polling dari ADR 0005.
