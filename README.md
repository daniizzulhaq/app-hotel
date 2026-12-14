# Kasir Resepsionis Hotel

Aplikasi kasir resepsionis hotel: buku tamu, booking + kalender, cekin menginap, transit per jam (countdown),
cekout + invoice/struk, layanan tamu, housekeeping, dan laporan keuangan (PDF/Excel).

**Stack:** Laravel 12 · PHP 8.3+ · MySQL · Blade + Tailwind CSS + Alpine.js · Breeze (login) · dompdf · Laravel Excel.

---

## 1. Kebutuhan

- PHP **8.3** atau lebih baru dengan ekstensi: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd`, `zip`, `xml`, `intl` (disarankan)
- Composer 2
- MySQL 8 / MariaDB 10.6+
- Node.js 20+ dan npm (hanya untuk build aset; tidak perlu di server bila folder `public/build` ikut diunggah)

## 2. Instalasi lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Buat database kosong `hotel_kasir` (utf8mb4), lalu sesuaikan `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hotel_kasir
DB_USERNAME=root
DB_PASSWORD=
```

Lanjutkan:

```bash
php artisan migrate --seed          # tabel + data awal (hotel, akun, tipe kamar, kamar, layanan)
php artisan db:seed --class=DemoSeeder   # (opsional) data contoh: tamu, booking, transit, transaksi
php artisan storage:link            # agar logo hotel bisa tampil
npm install && npm run build        # build CSS/JS
php artisan serve                   # buka http://127.0.0.1:8000
```

Saat pengembangan, jalankan `npm run dev` agar perubahan tampilan langsung terlihat.

## 3. Akun default

Semua akun memakai password **`password`**. Segera ganti setelah login pertama (menu **Profil**).

| Role          | Email                      | Akses |
|---------------|----------------------------|-------|
| Admin         | `admin@hotel.test`         | Semua menu |
| Resepsionis   | `resepsionis@hotel.test`   | Dashboard, Status Kamar, Buku Tamu, Booking, Cekin, Cekout, Transit, Layanan Tamu, Riwayat |
| Housekeeping  | `housekeeping@hotel.test`  | Kamar yang harus dibersihkan, kinerja diri sendiri |

## 4. Aturan bisnis singkat

- **Status kamar:** Tersedia → Dipesan (booking datang hari ini) → Terisi → Dibersihkan → Tersedia, plus Perbaikan.
- **Reservasi Full Day:** satu halaman untuk data tamu, pilihan banyak kamar, tanggal, layanan,
  diskon nominal/persen, total, dan pelunasan Tunai/Transfer/QRIS. Simpan data tamu langsung
  mencatatnya ke Buku Tamu sebelum kamar dipilih. Tidak ada batas jumlah pilihan kamar selain ketersediaan.
- **Menginap:** tanggal cekin bisa dipilih sampai hari ini; jam cekin otomatis mengikuti waktu server.
  Untuk tanggal mendatang, gunakan Booking. Cekout standar pukul 12.00;
  tanggal bisa dimundurkan, dan tambahan jam dikenai tarif per jam per kamar dari Pengaturan,
  dibulatkan ke atas. Harga kamar dan biaya undur cekout dapat diisi khusus per reservasi;
  harga master tetap. Total terdiri dari kamar + layanan + perpanjangan + denda, dikurangi diskon,
  tanpa pajak dan service. Jam perpanjangan yang sudah dibayar tidak ditagih dua kali.
- **Transit:** dibayar di depan, pakai paket jam atau jam manual × harga per jam. Lewat waktu kena
  `jam tambahan × harga jam tambahan` (dibulatkan ke atas). Harga transit final, tanpa pajak/service.
  Transit bisa diperpanjang atau diubah ke menginap; uang transit yang sudah dibayar menjadi DP.
  Form transit satu halaman memakai nama dan no. HP, pilihan banyak kamar, layanan tambahan,
  tanggal cekin, jam masuk, jam keluar, serta total durasi dan harga. Tanggal cekout tidak perlu diisi;
  jam keluar yang melewati tengah malam otomatis dihitung keesokan hari. Harga khusus per kamar
  berlaku untuk reservasi tersebut. Layanan tercatat satu kali dan dibayar bersama harga transit.
- **Booking:** satu form dengan urutan pilihan banyak kamar (harga termurah ke termahal), data tamu,
  lalu diskon nominal/persen, DP dan sisa pembayaran. Diskon dihitung dari total harga kamar,
  dibagi proporsional ke tiap kamar, dan disimpan sebagai nominal rupiah tetap. Diskon bisa diubah
  melalui Ubah Booking selama status menunggu, tampil di invoice, dan ikut terbawa saat cekin.
  DP tidak boleh melebihi total setelah diskon. Data tamu dan seluruh kamar tersimpan sekaligus; pencarian tanggal
  tidak menghapus isian tamu. DP total dibagi proporsional ke tiap kamar dan pembayaran sisa bisa
  dilanjutkan per kamar. Badge merah pada menu Booking menghitung booking yang menunggu cekin;
  angka berkurang setelah pembatalan atau cekin. Tanggal tidak boleh bentrok dengan booking/tamu lain di kamar yang sama. DP masuk kas
  kategori *DP Booking*; jika booking dibatalkan, DP tetap tercatat (hangus).
- **Kas otomatis:** setiap pembayaran tercatat di `cash_transactions` dengan kategori Menginap, Transit,
  Layanan, atau DP Booking. Transaksi otomatis tidak bisa diubah/dihapus dari menu Keuangan.
- **Kode transaksi:** `BK-YYYYMMDD-0001` (booking) dan `ST-YYYYMMDD-0001` (stay).
- **Cetak transaksi:** invoice, invoice gabungan, dan bukti cekin memakai kertas termal 58 mm.
  Invoice booking tersedia untuk resepsionis dan admin setelah menyimpan booking, di daftar Booking,
  serta halaman pembayaran/ubah booking; bisa dicetak ulang atau diunduh sebagai PDF.
  Pemesanan beberapa kamar sekaligus memakai satu invoice berisi rincian tiap kamar, DP, dan sisa
  pembayaran. Tarif booking baru disimpan saat pemesanan agar perubahan harga master tidak mengubah
  nominal invoice; tarif tersebut ikut dipakai saat cekin. Booking lama tetap bisa dicetak per data booking.
  PDF mengikuti panjang isi struk. Saat mencetak gunakan kertas 58 mm, skala 100%, tanpa header/footer browser.
  Halaman nota hanya memakai **PDF 58 mm (aplikasi cetak)**. Tekan **Cetak 58 mm** untuk menyiapkan
  file, lalu **Pilih aplikasi cetak** untuk membagikannya ke SmartPrinter atau aplikasi lain yang
  menerima PDF. File tetap selebar 58 mm, dengan tinggi mengikuti isi. Tidak ada pilihan cetak
  melalui dialog browser atau jalur khusus aplikasi printer. Jika browser tidak mendukung berbagi
  file, gunakan **Unduh PDF** lalu buka file tersebut di aplikasi cetak.

### Pasang sebagai aplikasi (PWA)

- Buka website melalui **HTTPS** pada tablet/HP atau laptop. Tekan **Pasang aplikasi** ketika browser
  menawarkannya, atau gunakan menu browser **Pasang aplikasi / Tambahkan ke layar utama**.
- Aplikasi memakai nama **Borneo Hotel**, ikon hotel, dan jendela mandiri. Login dan hak akses
  tetap sama. Tautan invoice tetap berada dalam aplikasi saat dibuka dari mode mandiri.
- Koneksi internet tetap diperlukan untuk data hotel, transaksi, dan PDF. Saat koneksi putus,
  tersedia halaman offline dengan tombol **Coba lagi**. Data tamu, invoice, dan halaman akun
  tidak disimpan oleh service worker; transaksi tidak diantrekan saat offline.
- Saat memperbarui hosting, unggah **public/manifest.webmanifest**, **public/sw.js**,
  **public/pwa/**, **public/js/**, **public/build/**, dan Blade yang berubah. Jika isi `public/`
  ditempatkan di `public_html`, salin berkas publik PWA ke `public_html` juga. Setelah memperbarui
  Blade, jalankan `php artisan view:clear`. Pemasangan PWA tidak memerlukan migrasi database baru.

## 5. Penjadwal (scheduler)

Perintah `hotel:sync-rooms` menandai kamar **Dipesan** untuk booking yang datang hari ini dan
dijalankan otomatis tiap 15 menit. Dashboard juga menjalankan sinkronisasi ini setiap dibuka,
sehingga aplikasi tetap benar walau cron belum dipasang. Untuk mengaktifkannya:

```bash
* * * * * cd /path/ke/app && php artisan schedule:run >> /dev/null 2>&1
```

## 6. Deploy ke cPanel (shared hosting)

1. **Siapkan di komputer lokal**
   ```bash
   composer install --no-dev --optimize-autoloader
   npm run build
   ```
   Kompres seluruh folder proyek (termasuk `vendor/` dan `public/build/`, tanpa `node_modules/`) menjadi ZIP.

2. **Unggah** ZIP lewat *File Manager* ke folder **di luar** `public_html`, misalnya `/home/USER/app-hotel`, lalu ekstrak.

3. **Arahkan web root ke folder `public`.** Pilih salah satu:
   - **(Disarankan)** Buat subdomain/addon domain dengan *Document Root* `app-hotel/public`.
   - Atau untuk domain utama: pindahkan isi `app-hotel/public/` ke `public_html/`, lalu edit
     `public_html/index.php` agar path menunjuk ke aplikasi:
     ```php
     require __DIR__.'/../app-hotel/vendor/autoload.php';
     $app = require_once __DIR__.'/../app-hotel/bootstrap/app.php';
     ```
     (sesuaikan juga baris `maintenance.php` bila ada).

4. **Database:** di *MySQL® Databases* buat database + user, beri *ALL PRIVILEGES*.

5. **`.env` produksi** (salin dari `.env.example`):
   ```dotenv
   APP_NAME="Kasir Hotel"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://hotel.domainanda.com
   APP_TIMEZONE=Asia/Jakarta

   DB_DATABASE=user_hotelkasir
   DB_USERNAME=user_hoteluser
   DB_PASSWORD=********

   SESSION_DRIVER=database
   CACHE_STORE=database

   SUPPORT_NAME="Tim Support"
   SUPPORT_PHONE="0812-xxxx-xxxx"
   SUPPORT_WHATSAPP=62812xxxxxxxx
   SUPPORT_EMAIL=support@domainanda.com
   LICENSE_OWNER="Nama Hotel"
   LICENSE_TYPE=Tahunan
   LICENSE_KEY=XXXX-XXXX-XXXX-XXXX
   LICENSE_EXPIRES_AT=2027-12-31
   ```

6. **Jalankan perintah** lewat *Terminal* cPanel (atau SSH):
   ```bash
   cd ~/app-hotel
   php artisan key:generate --force
   php artisan migrate --seed --force
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   Jika `storage:link` gagal (fungsi `symlink` dinonaktifkan hosting), buat symlink manual:
   `ln -s ~/app-hotel/storage/app/public ~/public_html/storage`.

7. **Izin folder:** `storage/` dan `bootstrap/cache/` harus bisa ditulis (755/775).

8. **Cron Jobs** (menu *Cron Jobs* cPanel, setiap menit):
   ```
   * * * * * /usr/local/bin/php /home/USER/app-hotel/artisan schedule:run >> /dev/null 2>&1
   ```
   Path PHP bisa berbeda; cek di *Select PHP Version* / dokumentasi hosting. Pastikan versi PHP ≥ 8.3.

9. Login dengan akun admin, **ganti semua password default**, lalu isi **Master → Profil Hotel**,
   **Tipe Kamar**, **Kamar**, dan **Pengaturan**. Cek **Status Aplikasi** untuk memastikan semua pemeriksaan hijau.

**Update versi:** unggah file baru (tanpa menimpa `.env` dan `storage/`), lalu jalankan
`php artisan migrate --force` dan perintah cache di langkah 6.

## 7. Pengujian

```bash
php artisan test
```

Tes memakai SQLite in-memory (lihat `phpunit.xml`), jadi tidak menyentuh database MySQL.
Cakupan: login & hak akses per role, master data, buku tamu, cekin/cekout (pajak, service, denda),
booking & deteksi bentrok, transit (paket, manual, perpanjang, lewat waktu, ubah ke menginap),
housekeeping & kinerja, keuangan (kas, laba rugi), riwayat, serta export PDF/Excel.

## 8. Struktur penting

| Lokasi | Isi |
|--------|-----|
| `app/Enums` | Role, status kamar/booking/stay/cleaning, metode bayar, kategori kas |
| `app/Services` | Logika transaksi (`CheckinService`, `CheckoutService`, `TransitService`, `BookingService`, `BillingCalculator`, `PaymentService`, `CleaningService`, …) memakai `DB::transaction` + `lockForUpdate` |
| `app/Http/Requests` | Validasi FormRequest |
| `app/Support/Menu.php` | Menu sidebar, bottom nav, dan grid menu mobile per role |
| `config/hotel.php` | Versi, kontak support, lisensi, kategori kas |
| `resources/views` | Blade (layout, komponen, halaman, print, export) |
