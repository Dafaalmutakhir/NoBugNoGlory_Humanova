# NoBugNoGlory-Humanova

## Menjalankan Humanova War Cuti

1. Konfigurasikan koneksi MySQL di `.env` ke database HRSystem yang sudah digunakan proyek.
2. Jalankan migration tambahan tanpa menghapus tabel atau data yang ada:

   ```powershell
   php artisan migrate --force
   ```

3. Jalankan frontend pada terminal pertama:

   ```powershell
   npm run dev
   ```

4. Jalankan Laravel pada terminal kedua:

   ```powershell
   php artisan serve
   ```

Peserta dapat membuat akun di `/register`, lalu masuk dan memilih OCC atau 2PL. Periode baru mendapatkan kuota terpisah sebanyak 50 slot untuk setiap metode.
Slot lama yang tidak memiliki catatan metode tetap tersimpan dan ditampilkan terpisah; slot tersebut tidak dimasukkan ke statistik OCC/2PL agar angka metode tidak dikarang.

## Pengujian

Jalankan pengujian aplikasi dengan SQLite:

```powershell
php artisan test --compact
```

Tes MySQL/InnoDB memerlukan database kosong terpisah bernama `hrsystem_war_cuti_test`. Buat database tersebut pada server MySQL yang sama, lalu jalankan migration dan tes integrasi dengan variabel proses berikut. Jangan arahkan tes ini ke database HRSystem.

```powershell
php artisan tinker --execute "DB::statement('CREATE DATABASE IF NOT EXISTS hrsystem_war_cuti_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')"
$env:DB_CONNECTION = 'mysql'
$env:DB_DATABASE = 'hrsystem_war_cuti_test'
$env:APP_ENV = 'testing'
php artisan migrate --force
php artisan test --compact tests\Feature\WarCutiMySqlConcurrencyTest.php
Remove-Item Env:DB_CONNECTION, Env:DB_DATABASE, Env:APP_ENV -ErrorAction SilentlyContinue
```

Tes integrasi menjalankan klaim OCC dan 2PL dari proses bersamaan serta memverifikasi row lock InnoDB sampai transaksi berakhir.

Untuk simulasi manual, buka beberapa sesi browser dengan akun peserta berbeda. Jalankan kelompok peserta OCC bersamaan untuk melihat konflik versi, dan kelompok 2PL bersamaan untuk melihat transaksi terserialisasi; peserta OCC dan 2PL juga dapat berjalan bersamaan karena kuotanya terpisah. Buka menu **Perbandingan** untuk melihat metrik transaksi yang tercatat.
