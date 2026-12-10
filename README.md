# SIPS — Sistem Perizinan Surat SMKN 1 Surabaya

Website internal SMKN 1 Surabaya untuk pengajuan dan persetujuan surat kegiatan
oleh OSIS dan ekstrakurikuler. Pengaju mengirim surat lewat website, surat
melewati jalur persetujuan sesuai asalnya, dan Waka Kesiswaan memberi ACC
final lalu mencetak surat yang disetujui.

**Status: Fase 1 (Fondasi) selesai.** Fase berikutnya (surat & alur inti)
menunggu konfirmasi pemilik proyek — lihat bagian [Status & Fase](#status--fase).

## Keputusan yang sudah dikonfirmasi pemilik proyek

| Keputusan | Pilihan | Dampak |
|---|---|---|
| Format nomor surat | Default brief §6: `{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}` (contoh `012/IZN/OSIS/XII/2026`), dapat diubah lewat `settings` | Dipakai `LetterNumberService` pada Fase 3 |
| Akun `admin` | Terpisah dari Waka. Admin mengelola akun/organisasi/jenis surat/pengaturan, **tidak** ikut menyetujui surat | Sudah tercermin di `LetterPolicy` (admin bisa melihat semua surat, tidak bisa review) |
| Revisi surat OSIS | Kembali ke Pembina OSIS dulu, lalu ke Waka (ulang dari awal jalur) | Dipakai `LetterWorkflowService` pada Fase 2 |
| Persetujuan Kepala Sekolah | **Perlu** — ditambahkan sebagai langkah setelah Waka | Menyimpang dari brief §4.2 awal: ada role `kepala_sekolah`, status `diajukan_ke_kepsek`, `current_step = kepsek`, dan setting `kepsek_name` / `kepsek_nip` / `kepsek_signature_path`. Cakupan pastinya (semua surat ekskul saja, atau semua surat) **perlu dikonfirmasi sebelum Fase 2** |
| Versi Laravel | **Laravel 12** (bukan 11 seperti brief §2) | Laravel 11.x terakhir terblokir advisory keamanan Composer `PKSA-7567-ypy7-f3yn` dan sudah EOL; Laravel 12 adalah versi yang didukung. API Breeze/Blade yang dipakai tidak berubah |
| Registrasi akun | Registrasi publik **dinonaktifkan** (`/register` → 404) | SIPS sistem internal: akun dibuat admin sekolah (menu admin pada Fase 5). Pengguna nonaktif ditolak saat login dan oleh Policy |

## Status & Fase

| Fase | Isi | Status |
|---|---|---|
| 1 — Fondasi | Laravel + Breeze + Tailwind, migration + model + seeder, role & Policy, layout dashboard per role | ✅ Selesai (sesi ini) |
| 2 — Surat & alur inti (mode form) | CRUD surat, `LetterWorkflowService`, review pembina OSIS / Waka / Kepala Sekolah, riwayat persetujuan, notifikasi in-app | ⏳ Menunggu konfirmasi |
| 3 — Penomoran & cetak | `LetterNumberService`, template surat + kop, PDF dengan tanda tangan, tombol cetak/tandai dicetak | ⏳ |
| 4 — Mode upload | Upload + validasi, unduh ber-otorisasi, lampiran | ⏳ |
| 5 — Admin & pelengkap | CRUD user/organisasi/jenis surat, pengaturan, arsip + pencarian/filter | ⏳ |
| 6 — Hardening | Test lanjutan, rate limit login, backup DB, panduan deploy, dokumentasi pengguna | ⏳ |

Pertanyaan terbuka yang tersisa (brief §13): format nomor asli sekolah
(sementara memakai default di atas), siapa menyediakan file kop surat &
tanda tangan Waka/Kepala Sekolah (Fase 3), dan cakupan persetujuan Kepala
Sekolah (sebelum Fase 2).

## Yang sudah ada di Fase 1

- **Stack**: Laravel 12, PHP 8.3, Laravel Breeze (Blade) + Tailwind CSS +
  Alpine.js, MySQL 8 (Laragon), PHPUnit.
- **Database** (`database/migrations`): `users` (+ `role`, `nip`, `phone`,
  `is_active`), `organizations`, `organization_user`, `letter_types`,
  `letters` (soft delete), `letter_approvals`, `letter_attachments`,
  `letter_number_sequences`, `settings`, `notifications`.
- **Enum** (`app/Enums`): `UserRole`, `LetterStatus`, `LetterMode`,
  `ApprovalAction`, `OrganizationType`, `OrganizationPosition`, `LetterStep`
  — masing-masing dengan label Bahasa Indonesia.
- **Model** (`app/Models`): `User`, `Organization`, `Letter`, `LetterType`,
  `LetterApproval`, `LetterAttachment`, `LetterNumberSequence`, `Setting`.
  Relasi memakai eager-loadable `with()`; `Letter::visibleTo($user)` adalah
  scope visibilitas yang selaras dengan `LetterPolicy`.
- **Policy** (`app/Policies/LetterPolicy`): `viewAny`, `view`, `create`,
  `createForOrganization`, `update`, `delete`, `submit`, `reviewPembina`,
  `reviewWaka`, `reviewKepsek`, `print`. Aturan §3 brief: pengguna hanya
  melihat surat organisasinya; Waka/Kepala Sekolah/Admin melihat semua;
  Pembina OSIS hanya surat OSIS; Pembina Ekskul hanya ekskul binaannya.
  Surat `disetujui`/`dicetak` tidak bisa diedit.
- **Dashboard per role** (`DashboardController` + `dashboard.blade.php`):
  sapaan + label role + deskripsi tugas, chip organisasi user,
  kartu jumlah surat per status (hanya yang terlihat oleh user), dan
  5 surat terbaru yang terlihat. Berbahasa Indonesia.
- **Seeder** (`database/seeders`): organisasi contoh (OSIS, Ekskul Basket,
  IT Club), 1 akun demo per role, 4 jenis surat awal, dan pengaturan
  sekolah. Semua idempoten (`updateOrCreate`).

## Menjalankan secara lokal (Laragon)

Prasyarat: Laragon dengan PHP 8.3 dan MySQL 8, Composer, Node.js.

```powershell
# 1. Salin env (sekali saja) lalu sesuaikan kredensial DB
copy .env.example .env

# 2. Instal dependensi PHP & Node, lalu build aset
php composer.phar install                                  # atau: composer install
npm install
npm run build

# 3. Buat database MySQL kosong bernama sips_smkn1, lalu:
php artisan key:generate
php artisan migrate:fresh --seed

# 4. Jalankan
php artisan serve
# Buka http://127.0.0.1:8000
```

> Di mesin pengembangan ini awalnya `php`/`composer` tidak ada di `PATH`;
> gunakan `C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe` dan
> `C:\laragon\bin\composer\composer.phar`. Ekstensi `zip` pada `php.ini`
> Laragon perlu diaktifkan (`extension=zip`) agar Composer berjalan.

### Akun demo hasil seeding

Password diambil dari env `SEED_DEMO_PASSWORD`; bila kosong, seeder memakai
`password` dan mencetak peringatan ke console. **Jangan** dipakai di produksi.

| Email | Role | Organisasi |
|---|---|---|
| `osis@sips.test` | OSIS (pengurus) | OSIS |
| `pembina.osis@sips.test` | Pembina OSIS | OSIS |
| `pembina.ekskul@sips.test` | Pembina Ekskul | Ekskul Basket, IT Club |
| `waka@sips.test` | Waka Kesiswaan | — |
| `kepsek@sips.test` | Kepala Sekolah | — |
| `admin@sips.test` | Admin | — |

## Test

```powershell
php artisan test
```

Mencakup test Breeze bawaan (auth/profil) plus:

- `tests/Feature/AuthorizationTest.php` — visibilitas per role (termasuk
  "OSIS tidak bisa membuka surat ekskul"), aturan buat/edit surat,
  permission review per status & role, user nonaktif tidak bisa login,
  registrasi publik nonaktif.
- `tests/Feature/DashboardTest.php` — dashboard tampil untuk semua role,
  surat terbaru yang terlihat sesuai hak akses.
- `tests/Feature/SeederTest.php` — data demo per role & idempotensi seeder.
