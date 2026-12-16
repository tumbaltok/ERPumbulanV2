# ERPumbulanV2 — Portal Pengajuan & Persetujuan Cuti/Ijin

Aplikasi ERP internal berbasis Laravel untuk pengelolaan autentikasi karyawan serta alur pengajuan, pencetakan formulir tanda tangan basah atasan, unggah dokumen hasil scan, dan verifikasi persetujuan oleh Staff HRD/SDM di **PT. META ADHYA TIRTA UMBULAN**.

---

## 1. Fitur Utama

- **Autentikasi, Profil & Jadwal Kerja Karyawan (Selaras Project Umbulan)**
  - Halaman **Login** dan **Register** bergaya korporat PT. META ADHYA TIRTA UMBULAN menggunakan aset `/images/iconfav.png`.
  - Registrasi publik otomatis menetapkan peran dasar **Karyawan** (`12 hari` kuota tahunan) serta menyimpan profil (`name`, `email`, `nip`, `job_title`, `gender`, `station_id`) dengan daftar Bagian/Jabatan resmi PT META Umbulan dan pola jadwal kerja:
    - **Jadwal Reguler (`normal`)**: Senin–Jumat `07:00–16:00 WIB` (Sabtu/Minggu & Hari Libur Nasional OFF).
    - **Jadwal Roster (`roster`)**: Rotasi setiap **Selasa pukul 07:00 WIB** dengan siklus `1 Minggu Pagi (07:00–19:00)` → `1 Minggu Malam (19:00–07:00)` → `1 Minggu Libur (OFF)`.
  - Sistem menampilkan status kerja real-time (**ON / OFF / CUTI**) pada Dashboard, Profil, dan Manajemen Karyawan HRD.
  - Proteksi percobaan login (`RateLimiter`) serta middleware anti-cache halaman terautentikasi (`prevent-back-history`).

- **Kontrol Akses Berbasis 2 Peran (`Role`)**
  - **Karyawan (`karyawan`)**: Seluruh pengguna/pegawai terlepas dari `job_title` — mengajukan cuti/ijin, mengedit pengajuan sebelum dikirim ke HRD, mencetak formulir resmi untuk approval manual basah, mengunggah scan formulir bertanda tangan atasan (termasuk upload ulang bila ditolak), serta menerima notifikasi status.
  - **Staff HRD (`hrd`)**: Memverifikasi antrean pengajuan cuti (`/hrd/cuti`), menyetujui/menolak pengajuan, mengelola role, jadwal kerja & kuota cuti karyawan (`/hrd/karyawan`), mengelola Hari Libur Nasional (`/hrd/holidays`), serta melihat rekap & export laporan CSV (`/hrd/laporan`).

- **Formulir Cetak Resmi (`cuticetak.blade.php`, `carcetak.blade.php`, `mprcetak.blade.php`) & Export PDF**
  - Cuti/Ijin: mempertahankan tata letak kop `PT.META ADHYA TIRTA UMBULAN`, checklist jenis cuti, blok catatan SDM, serta ruang TTD manual basah.
  - **CAR (Cash Advance Request)** & **MPR (Material/Service Procurement Request)**: menggunakan alur yang sama dengan Cuti — karyawan mengisi form rincian item & lampiran opsional, mencetak formulir HTML/PDF untuk ditandatangani secara fisik oleh pimpinan terkait, mengunggah hasil scan berkas yang telah disetujui pimpinan, dan direview serta disahkan oleh Staff HRD.
  - Seluruh formulir mendukung tampilan print-friendly browser (`/cetak`) dan export PDF via `barryvdh/laravel-dompdf` (`/pdf`).

---

## 2. Alur Bisnis End-to-End (Langkah 1–7)

```mermaid
flowchart LR
    A["1-3. Karyawan Input Pengajuan<br/>(draft / menunggu_upload_ttd)"] --> B["4. Cetak Form / PDF<br/>(cuticetak.blade.php)"]
    B --> C["TTD Fisik Atasan<br/>& Scan Formulir"]
    C --> D["5-6. Upload Scan & Ajukan ke HRD<br/>(menunggu_approval_hrd)"]
    D --> E{"7. Verifikasi Staff HRD"}
    E -->|Disetujui| F["approved<br/>(Catat Validator + Potong Saldo via DB::transaction)"]
    E -->|Ditolak| G["rejected<br/>(Catat Alasan Penolakan, Saldo Tetap)"]
```

### Status Pengajuan Cuti (`pengajuan_cutis.status`)
| Status | Keterangan | Aksi yang Tersedia |
| :--- | :--- | :--- |
| `draft` | Pengajuan disimpan sebagai draft awal oleh karyawan | Edit, Cetak Form, Upload Scan & Ajukan ke HRD, Hapus |
| `menunggu_upload_ttd` | Pengajuan siap dicetak untuk dimintakan tanda tangan fisik atasan | Edit, Cetak Form/PDF, Upload Scan & Ajukan ke HRD, Hapus |
| `menunggu_approval_hrd` | Scan formulir bertanda tangan atasan telah diunggah & masuk antrean HRD | Preview/Unduh Scan, Review & Approval/Reject oleh HRD |
| `approved` | Disetujui oleh Staff HRD; saldo cuti telah diperbarui jika memotong kuota | Cetak Form/PDF (menampilkan nama validator & tanggal HRD) |
| `rejected` | Ditolak oleh Staff HRD disertai catatan alasan penolakan; saldo tidak berkurang | Lihat alasan penolakan, Upload Ulang Scan & Ajukan Kembali |

---

## 3. Cara Kerja & Arsitektur Teknis

### A. Kalkulasi Hari, Jadwal Kerja & Aturan Saldo (`ScheduleService`, `HolidayService`, `CutiService`)
1. **Perhitungan Otomatis `total_hari`**:
   - Untuk karyawan jadwal **Reguler (`normal`)**, `CutiService::hitungTotalHari()` menghitung hari kerja efektif Senin–Jumat serta otomatis mengecualikan **Akhir Pekan** dan **Hari Libur Nasional** (`holidays` via `HolidayService`).
   - Untuk karyawan jadwal **Roster (`roster`)**, minggu jadwal `libur` (rotasi Selasa 07:00 WIB) tidak memotong hari cuti.
   - Untuk `Cuti Melahirkan` (`CM`), durasi dihitung berdasarkan hari kalender penuh.
   - Kalkulasi dijalankan secara real-time di JavaScript (`cuti/_form.blade.php`) dan dihitung ulang secara otoritatif di backend saat `store()` / `update()`.
2. **Pemotongan Saldo Aman (`DB::transaction` + `lockForUpdate`)**:
   - Saat Staff HRD menyetujui pengajuan (`approveHrd`):
     - Baris `pengajuan_cutis` dan baris `users` (serta `saldo_cutis`) dikunci menggunakan `lockForUpdate()` di dalam `DB::transaction()`.
     - Sistem memeriksa status harus `menunggu_approval_hrd`, `is_saldo_deducted === false`, `hrd_approved_at === null`, serta dokumen scan tersedia (mencegah pemotongan saldo ganda).
     - Jika jenis/sub cuti memotong kuota tahunan (`apakahMemotongSaldo()`):
       - Kuota tahunan adalah **12 hari per tahun** (`sisa_cuti_tahun_berjalan`). Sisa cuti tahun sebelumnya yang tidak terpakai saat pergantian tahun dibawa ke `sisa_cuti_tahun_lalu` dan berlaku hingga **batas bulan yang ditetapkan HRD** (default **Juni / bulan ke-6** melalui `app_settings.carry_over_max_month`). Memasuki bulan setelah batas berlaku (misal **1 Juli**), sisa `sisa_cuti_tahun_lalu` yang belum terpakai otomatis **hangus menjadi `0`** melalui `CutiService::ensureCurrentYearQuota()` maupun command terjadwal `php artisan cuti:reset-tahunan`.
       - Total saldo efektif untuk tanggal pengajuan divalidasi `>= total_hari` (`getAvailableQuotaForDate()`): untuk pengajuan dalam periode berlaku (Januari–Juni), pemotongan memprioritaskan **`sisa_cuti_tahun_lalu` terlebih dahulu** sebelum mengurangi **`sisa_cuti_tahun_berjalan`**; untuk tanggal di bulan setelah batas berlaku (Juli–Desember), hanya `sisa_cuti_tahun_berjalan` yang dapat digunakan.
       - Snapshot saldo (`saldo_tahun_lalu_snapshot`, `saldo_tahun_berjalan_snapshot`, `outstanding_snapshot`) disimpan pada record `pengajuan_cutis` agar cetakan historis `cuticetak.blade.php` tetap konsisten.
     - Sistem mengirimkan notifikasi database (`PengajuanCutiStatusNotification`) ke pemohon.
   - Jika Staff HRD menolak pengajuan (`rejectHrd`), status berubah menjadi `rejected` beserta `catatan_penolakan` tanpa mengurangi saldo cuti karyawan dan mengirim notifikasi ke pemohon agar dapat mengunggah ulang scan perbaikan.

### B. Struktur Komponen Utama
- **Models (`app/Models/`)**:
  - `User`, `Role`, `Station`, `JenisCuti`, `SubCuti`, `SaldoCuti`, `PengajuanCuti`, `Holiday`, `AppSetting`
- **Services & Notifications**:
  - `App\Services\ScheduleService`, `App\Services\HolidayService`, `App\Services\CutiService`
  - `App\Notifications\PengajuanCutiStatusNotification`
- **Controllers**:
  - `app/Http/Controllers/Auth/AuthController.php` (`showLoginForm`, `login`, `showRegisterForm`, `register`, `logout`)
  - `app/Http/Controllers/DashboardController.php` (`index`)
  - `app/Http/Controllers/ProfileController.php` (`edit`, `update`)
  - `app/Http/Controllers/NotificationController.php` (`markRead`, `markAllRead`)
  - `app/Http/Controllers/Cuti/PengajuanCutiController.php` (`index`, `create`, `store`, `edit`, `update`, `show`, `cetak`, `pdf`, `uploadScanAndSubmit`, `downloadScan`, `subCuti`, `destroy`)
  - `app/Http/Controllers/Cuti/HrdApprovalCutiController.php` (`index`, `show`, `approveHrd`, `rejectHrd`)
  - `app/Http/Controllers/Cuti/HrdKaryawanController.php` (`index`, `update`, `updateSettings`)
  - `app/Http/Controllers/Cuti/HolidayController.php` (`index`, `store`, `update`, `destroy`, `sync`)
  - `app/Http/Controllers/Cuti/HrdStationController.php` (`index`, `store`, `update`, `destroy`)
  - `app/Http/Controllers/Cuti/HrdLaporanController.php` (`index`, `exportCsv`)
- **Form Requests (`app/Http/Requests/`)**:
  - `Auth/LoginRequest`, `Auth/RegisterRequest`, `Profile/UpdateProfileRequest`
  - `Cuti/StorePengajuanCutiRequest`, `Cuti/UploadScanCutiRequest`, `Cuti/ApproveHrdCutiRequest`, `Cuti/RejectHrdCutiRequest`
- **Middleware (`app/Http/Middleware/`)**:
  - `CheckRole` (`role:hrd`)
  - `PreventBackHistory` (`prevent-back-history`)
- **Views (`resources/views/`)**:
  - Auth: `auth/login.blade.php`, `auth/register.blade.php`
  - Layout & Dashboard: `layouts/app.blade.php`, `dashboard/index.blade.php`, `profile/edit.blade.php`
  - Cuti: `cuti/index.blade.php`, `cuti/_form.blade.php`, `cuti/create.blade.php`, `cuti/edit.blade.php`, `cuti/show.blade.php`, `cuti/cuticetak.blade.php`
  - HRD: `hrd/cuti/index.blade.php`, `hrd/cuti/show.blade.php`, `hrd/karyawan/index.blade.php`, `hrd/stations/index.blade.php`, `hrd/holidays/index.blade.php`, `hrd/laporan/index.blade.php`

### C. Daftar Route Utama (`routes/web.php`)
- `GET /login`, `POST /login`, `GET /register`, `POST /register`, `POST /logout`
- `GET /dashboard`, `GET /profile`, `PUT /profile`
- `POST /notifications/{id}/read`, `POST /notifications/read-all`
- `GET /cuti`, `GET /cuti/ajukan`, `POST /cuti/store`, `GET /cuti/{pengajuan}`, `GET /cuti/{pengajuan}/edit`, `PUT /cuti/{pengajuan}`, `DELETE /cuti/{pengajuan}`
- `GET /cuti/{pengajuan}/cetak`, `GET /cuti/{pengajuan}/pdf`
- `POST /cuti/{pengajuan}/upload-scan`, `GET /cuti/{pengajuan}/scan`
- `GET /hrd/cuti`, `GET /hrd/cuti/{pengajuan}`, `POST /hrd/cuti/{pengajuan}/approve`, `POST /hrd/cuti/{pengajuan}/reject`, `GET|PUT /hrd/karyawan`, `PUT /hrd/karyawan/settings`, `GET|POST|PUT|DELETE /hrd/stations`, `GET|POST|PUT|DELETE /hrd/holidays`, `GET /hrd/laporan`, `GET /hrd/laporan/export` *(middleware `role:hrd`)*
- Modul **CAR & MPR**: `/car`, `/car/ajukan`, `/car/{car}/cetak`, `/car/{car}/pdf`, `/car/{car}/upload-scan`, `/mpr`, `/mpr/ajukan`, `/mpr/{mpr}/cetak`, `/mpr/{mpr}/pdf`, `/mpr/{mpr}/upload-scan`, serta review HRD di `/hrd/car` & `/hrd/mpr`.

---

## 4. Panduan Instalasi & Menjalankan Project

### Prasyarat
- PHP >= 8.3 (ekstensi `pdo_sqlite` / `pdo_mysql`, `gd`, `fileinfo`, `mbstring`)
- Composer & Node.js + npm
- Laragon (Apache/Nginx + MySQL opsional) atau `php artisan serve`

### Langkah Setup
1. **Install dependensi backend & frontend**:
   ```powershell
   composer install
   npm install
   npm run build
   ```
2. **Konfigurasi `.env`**:
   - Salin `.env.example` ke `.env` (jika belum ada) dan generate app key:
     ```powershell
     copy .env.example .env
     php artisan key:generate
     ```
   - **Menggunakan SQLite (siap pakai)**:
     Pastikan file `database/database.sqlite` ada dan `.env` berisi `DB_CONNECTION=sqlite`.
   - **Menggunakan MySQL (Laragon)**:
     Pastikan service MySQL di Laragon berjalan, buat database `erp_umbulan_v2`, lalu sesuaikan `.env`:
     ```env
     APP_URL=http://erpumbulanv2.test
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=erp_umbulan_v2
     DB_USERNAME=root
     DB_PASSWORD=
     ```
3. **Jalankan migrasi & storage link**:
   - **Untuk Production (tanpa seeder & tanpa akun demo)**:
     Seluruh data master (2 role, 4 stasiun, 4 jenis cuti, 11 sub cuti, dan libur nasional baseline) sudah masuk otomatis lewat migrasi backend:
     ```powershell
     php artisan migrate --force
     php artisan storage:link
     php artisan user:make-hrd email.hrd@umbulan.co.id
     ```
   - **Untuk Development / Demo Lokal (dengan akun user demo)**:
     ```powershell
     php artisan migrate:fresh --seed
     php artisan storage:link
     ```
   - **Kalender Libur Nasional Otomatis & Terkendali HRD**: Saat memasuki tahun baru (2028+), `HolidayService` otomatis melengkapi 5 tanggal merah tetap dan mencoba menarik draf libur nasional dari `APIHariLibur_V2` dengan cooldown cache (tanpa menimpa entri `manual_admin` HRD), serta didukung scheduler `php artisan holidays:sync`.
4. **Menjalankan di Laragon**:
   - Pastikan `DocumentRoot` virtual host `erpumbulanv2.test` mengarah ke `.../ERPumbulanV2/public` (jika baru selesai install, klik **Stop → Start All** pada Laragon agar virtual host otomatis mengarah ke folder `public/`).
   - Akses aplikasi melalui `http://erpumbulanv2.test` (atau jalankan `php artisan serve` untuk akses via `http://127.0.0.1:8000`).

---

## 5. Akun Demo & Pengujian

### Akun Bawaan (`MasterDataSeeder` — Khusus Non-Production)
Password seluruh akun demo: `password`

| Peran | Nama | Email | Jabatan | Jadwal Kerja | Saldo Awal |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Karyawan** | Yoga | `yoga@umbulan.local` | `OPERATOR (Umbulan)` | Reguler (Senin–Jumat) | 12 Hari (Reset tahunan) |
| **Karyawan** | Budi Santoso | `budi@umbulan.local` | `SPV OPERATOR (Umbulan)` | Roster (Rotasi Selasa Pagi) | 12 Hari (Reset tahunan) |
| **Karyawan** | Hendra Wijaya | `manager@umbulan.local` | `GENERAL MANAGER` | Reguler (Senin–Jumat) | 12 Hari (Reset tahunan) |
| **Staff HRD** | Siti Rahmawati | `hrd@umbulan.local` | `HRD` | Reguler (Senin–Jumat) | 12 Hari (Reset tahunan) |

### Menjalankan Automated Tests
```powershell
php artisan test
```
Suite pengujian mencakup `tests/Feature/MasterMigrationDataTest.php`, `tests/Feature/AuthTest.php`, `tests/Feature/CutiWorkflowTest.php`, `tests/Feature/ScheduleAndHrdAdminTest.php`, dan `tests/Feature/ExampleTest.php` yang memverifikasi injeksi master data otomatis via migrasi tanpa seeder, 2 role (User & HRD), registrasi, jadwal kerja Reguler/Roster (`ON/OFF/CUTI`), kalkulasi hari kerja bebas akhir pekan & libur nasional, edit/ajukan ulang cuti, manajemen karyawan/libur/export CSV HRD, notifikasi database, cetak formulir & PDF, validasi upload scan, serta approval/penolakan HRD dan keamanan pemotongan saldo.
