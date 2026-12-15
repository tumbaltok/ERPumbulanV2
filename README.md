# ERPumbulanV2 — Portal Pengajuan & Persetujuan Cuti/Ijin

Aplikasi ERP internal berbasis Laravel untuk pengelolaan autentikasi karyawan serta alur pengajuan, pencetakan formulir tanda tangan basah atasan, unggah dokumen hasil scan, dan verifikasi persetujuan oleh Staff HRD/SDM di **PT. META ADHYA TIRTA UMBULAN**.

---

## 1. Fitur Utama

- **Autentikasi & Profil Karyawan (UI Selaras Project Umbulan)**
  - Halaman **Login** dan **Register** bergaya korporat PT. META ADHYA TIRTA UMBULAN menggunakan aset `/images/iconfav.png`.
  - Mendukung pengisian profil lengkap saat registrasi maupun pembaruan profil (`name`, `email`, `nip`, `job_title`, `gender`, `station_id`, `role_id`, `atasan_langsung_id`, `atasan_dua_id`, `tmt_bekerja`, `sisa_cuti_tahun_lalu`, `kuota_cuti_tahun_berjalan`, dan upload gambar `signature`).
  - Proteksi percobaan login (`RateLimiter`) serta middleware anti-cache halaman terautentikasi (`prevent-back-history`).

- **Kontrol Akses Berbasis Peran (`Role`)**
  - **Karyawan (`karyawan`)**: Mengajukan cuti/ijin, mencetak formulir resmi, mengunggah scan formulir bertanda tangan atasan, dan memantau riwayat pengajuan pribadi.
  - **Atasan (`atasan`)**: Memantau pengajuan cuti tim/bawahan yang membutuhkan tanda tangan fisik serta mengajukan cuti pribadi.
  - **Staff HRD (`hrd`)**: Mengakses antrean verifikasi HRD (`/hrd/cuti`), melihat preview/unduhan file scan bertanda tangan atasan, menyetujui (`approved`) dengan pemotongan kuota aman, atau menolak (`rejected`) beserta catatan penolakan.

- **Formulir Cetak Resmi (`cuticetak.blade.php`) & Export PDF**
  - Mempertahankan tata letak kop `PT.META ADHYA TIRTA UMBULAN`, checklist 4 jenis cuti (`Ijin Meninggalkan Pekerjaan`, `Cuti Family Visit/ Penugasan Sementara per 3 bulan`, `Cuti Melahirkan`, `Cuti`), blok `(diisi oleh bagian SDM) Catatan` yang tersinkronisasi dengan saldo cuti karyawan, serta blok tanda tangan (`Diajukan oleh :`, `Menyetujui :`, `Mengetahui :`).
  - Mendukung tampilan print-friendly browser (`/cuti/{id}/cetak`) dan export PDF via `barryvdh/laravel-dompdf` (`/cuti/{id}/pdf`).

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
| `draft` | Pengajuan disimpan sebagai draft awal oleh karyawan | Cetak Form, Upload Scan & Ajukan ke HRD, Hapus |
| `menunggu_upload_ttd` | Pengajuan siap dicetak untuk dimintakan tanda tangan fisik atasan | Cetak Form/PDF, Upload Scan & Ajukan ke HRD, Hapus |
| `menunggu_approval_hrd` | Scan formulir bertanda tangan atasan telah diunggah & masuk antrean HRD | Preview/Unduh Scan, Review & Approval/Reject oleh HRD |
| `approved` | Disetujui oleh Staff HRD; saldo cuti telah diperbarui jika memotong kuota | Cetak Form/PDF (menampilkan nama validator & tanggal HRD) |
| `rejected` | Ditolak oleh Staff HRD disertai catatan alasan penolakan; saldo tidak berkurang | Lihat alasan penolakan & preview scan |

---

## 3. Cara Kerja & Arsitektur Teknis

### A. Kalkulasi Hari & Aturan Saldo (`App\Services\CutiService`)
1. **Perhitungan Otomatis `total_hari`**:
   - Untuk jenis cuti reguler (`Cuti`, `Ijin Meninggalkan Pekerjaan`, `Cuti Family Visit`), `CutiService::hitungTotalHari()` menghitung hari kerja efektif (Senin–Jumat, mengecualikan Sabtu & Minggu).
   - Untuk `Cuti Melahirkan` (`CM`), durasi dihitung berdasarkan hari kalender penuh.
   - Kalkulasi dijalankan secara real-time di antarmuka JavaScript (`cuti/create.blade.php`) dan dihitung ulang secara otoritatif di backend saat `store()`.
2. **Pemotongan Saldo Aman (`DB::transaction` + `lockForUpdate`)**:
   - Saat Staff HRD menyetujui pengajuan (`approveHrd`):
     - Baris `pengajuan_cutis` dan baris `users` (serta `saldo_cutis`) dikunci menggunakan `lockForUpdate()` di dalam `DB::transaction()`.
     - Sistem memeriksa status harus `menunggu_approval_hrd`, `is_saldo_deducted === false`, `hrd_approved_at === null`, serta dokumen scan tersedia (mencegah pemotongan saldo ganda).
     - Jika jenis/sub cuti memotong kuota tahunan (`apakahMemotongSaldo()`):
       - Total sisa cuti (`sisa_cuti_tahun_lalu + sisa_cuti_tahun_berjalan`) divalidasi harus `>= total_hari` agar saldo tidak pernah menjadi minus.
       - Pemotongan memprioritaskan `sisa_cuti_tahun_lalu` terlebih dahulu, lalu sisanya memotong `sisa_cuti_tahun_berjalan`, sekaligus menyinkronkan tabel `saldo_cutis`.
       - Snapshot saldo (`saldo_tahun_lalu_snapshot`, `saldo_tahun_berjalan_snapshot`, `outstanding_snapshot`) disimpan pada record `pengajuan_cutis` agar cetakan historis `cuticetak.blade.php` tetap konsisten.
   - Jika Staff HRD menolak pengajuan (`rejectHrd`), status berubah menjadi `rejected` beserta `catatan_penolakan` tanpa mengurangi saldo cuti karyawan.

### B. Struktur Komponen Utama
- **Models (`app/Models/`)**:
  - `User`, `Role`, `Station`, `JenisCuti`, `SubCuti`, `SaldoCuti`, `PengajuanCuti`
- **Controllers**:
  - `app/Http/Controllers/Auth/AuthController.php` (`showLoginForm`, `login`, `showRegisterForm`, `register`, `logout`)
  - `app/Http/Controllers/DashboardController.php` (`index`)
  - `app/Http/Controllers/ProfileController.php` (`edit`, `update`)
  - `app/Http/Controllers/Cuti/PengajuanCutiController.php` (`index`, `create`, `store`, `show`, `cetak`, `pdf`, `uploadScanAndSubmit`, `downloadScan`, `subCuti`, `destroy`)
  - `app/Http/Controllers/Cuti/HrdApprovalCutiController.php` (`index`, `show`, `approveHrd`, `rejectHrd`)
  - `app/Http/Controllers/Cuti/AtasanCutiController.php` (`index`)
- **Form Requests (`app/Http/Requests/`)**:
  - `Auth/LoginRequest`, `Auth/RegisterRequest`, `Profile/UpdateProfileRequest`
  - `Cuti/StorePengajuanCutiRequest`, `Cuti/UploadScanCutiRequest`, `Cuti/ApproveHrdCutiRequest`, `Cuti/RejectHrdCutiRequest`
- **Middleware (`app/Http/Middleware/`)**:
  - `CheckRole` (`role:hrd,admin`, `role:atasan,hrd,admin`)
  - `PreventBackHistory` (`prevent-back-history`)
- **Views (`resources/views/`)**:
  - Auth: `auth/login.blade.php`, `auth/register.blade.php`
  - Layout & Dashboard: `layouts/app.blade.php`, `dashboard/index.blade.php`, `profile/edit.blade.php`
  - Cuti: `cuti/index.blade.php`, `cuti/create.blade.php`, `cuti/show.blade.php`, `cuti/cuticetak.blade.php`
  - HRD & Atasan: `hrd/cuti/index.blade.php`, `hrd/cuti/show.blade.php`, `atasan/cuti/index.blade.php`

### C. Daftar Route Utama (`routes/web.php`)
- `GET /login`, `POST /login`, `GET /register`, `POST /register`, `POST /logout`
- `GET /dashboard`, `GET /profile`, `PUT /profile`
- `GET /cuti` (`cuti.index`), `GET /cuti/ajukan` (`cuti.create`), `POST /cuti/store` (`cuti.store`), `GET /cuti/{pengajuan}` (`cuti.show`), `DELETE /cuti/{pengajuan}` (`cuti.destroy`)
- `GET /cuti/{pengajuan}/cetak` (`cuti.cetak`), `GET /cuti/{pengajuan}/pdf` (`cuti.pdf`)
- `POST /cuti/{pengajuan}/upload-scan` (`cuti.upload-scan`), `GET /cuti/{pengajuan}/scan` (`cuti.download-scan`)
- `GET /atasan/cuti` (`atasan.cuti.index`) *(middleware `role:atasan,hrd,admin`)*
- `GET /hrd/cuti` (`hrd.cuti.index`), `GET /hrd/cuti/{pengajuan}` (`hrd.cuti.show`), `POST /hrd/cuti/{pengajuan}/approve` (`hrd.cuti.approve`), `POST /hrd/cuti/{pengajuan}/reject` (`hrd.cuti.reject`) *(middleware `role:hrd,admin`)*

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
3. **Jalankan migrasi, seeder, dan storage link**:
   ```powershell
   php artisan migrate:fresh --seed
   php artisan storage:link
   ```
4. **Menjalankan di Laragon**:
   - Pastikan `DocumentRoot` virtual host `erpumbulanv2.test` mengarah ke `.../ERPumbulanV2/public` (jika baru selesai install, klik **Stop → Start All** pada Laragon agar virtual host otomatis mengarah ke folder `public/`).
   - Akses aplikasi melalui `http://erpumbulanv2.test` (atau jalankan `php artisan serve` untuk akses via `http://127.0.0.1:8000`).

---

## 5. Akun Demo & Pengujian

### Akun Bawaan (`MasterDataSeeder`)
Password seluruh akun demo: `password`

| Peran | Nama | Email | Jabatan | Saldo Awal |
| :--- | :--- | :--- | :--- | :--- |
| **Karyawan** | Yoga | `yoga@umbulan.local` | Operator Transmisi & Produksi | 2 (Thn Lalu) + 12 (Thn Kini) = 14 Hari |
| **Atasan** | Budi Santoso | `atasan@umbulan.local` | Supervisor Transmisi Umbulan | 1 + 12 = 13 Hari |
| **Atasan (Mgr)** | Hendra Wijaya | `manager@umbulan.local` | Manager Operasional | 0 + 12 = 12 Hari |
| **Staff HRD** | Siti Rahmawati | `hrd@umbulan.local` | Staff HRD / SDM | 0 + 12 = 12 Hari |

### Menjalankan Automated Tests
```powershell
php artisan test
```
Suite pengujian mencakup `tests/Feature/AuthTest.php`, `tests/Feature/CutiWorkflowTest.php`, dan `tests/Feature/ExampleTest.php` yang memverifikasi autentikasi, proteksi middleware role, kalkulasi hari, cetak formulir & PDF, validasi upload scan, serta approval/penolakan HRD dan keamanan pemotongan saldo.
