# SIPS — Sistem Perizinan Surat SMKN 1 Surabaya

Website internal SMKN 1 Surabaya untuk pengajuan dan persetujuan surat kegiatan
oleh OSIS dan ekstrakurikuler. Pengaju mengirim surat lewat website, surat
melewati jalur persetujuan sesuai asalnya, dan Waka Kesiswaan memberi ACC
final lalu mencetak surat yang disetujui.

**Status: Fase 1–5 selesai** (terakhir: CRUD user & jenis surat, arsip, ekspor CSV).
Fase berikutnya (hardening & deploy) menunggu konfirmasi pemilik proyek —
lihat bagian [Status & Fase](#status--fase).
Brief lengkap yang sudah konsisten dengan keputusan di bawah ada di
[`agent.md`](agent.md).

## Keputusan yang sudah dikonfirmasi pemilik proyek

| Keputusan | Pilihan | Dampak |
|---|---|---|
| Format nomor surat | Default brief §6: `{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}` (contoh `012/IZN/OSIS/XII/2026`), dapat diubah lewat `settings` | Dipakai `LetterNumberService` pada Fase 3 |
| Akun `admin` | Terpisah dari Waka. Admin mengelola akun/organisasi/jenis surat/pengaturan, **tidak** ikut menyetujui surat | Sudah tercermin di `LetterPolicy` (admin bisa melihat semua surat, tidak bisa review) |
| Revisi surat OSIS | Kembali ke Pembina OSIS dulu, lalu ke Waka (ulang dari awal jalur) | Dipakai `LetterWorkflowService` pada Fase 2 |
| Persetujuan Kepala Sekolah | **Hanya untuk jenis surat tertentu**: flag `letter_types.requires_principal` (default `false`). Bila `true`, ACC Waka → status `diajukan_ke_kepsek` (role `kepala_sekolah`, `current_step = kepsek`), ACC Kepala Sekolah = final; bila `false`, ACC Waka langsung final | Nilai awal seeder: `IZN` & `DANA` = true; `DISP` & `UND` = false. Admin dapat mengubah lewat CRUD jenis surat (Fase 5) |
| Kop & tanda tangan | **Placeholder** dulu (`resources/placeholders/`, disalin seeder ke disk public); admin/waka mengunggah file asli lewat halaman **Pengaturan** (`/pengaturan`) | Setting `kop_surat_path`, `waka_signature_path`, `kepsek_signature_path`; seeder `firstOrCreate` agar unggahan admin tidak tertimpa |
| Login | **Email atau username** — kolom `users.username` (unik, nullable) ditambahkan | Field form tetap bernama `email` (validasi string); akun demo/factory/admin selalu punya username |
| Organisasi ekskul oleh Waka | Waka dapat **menambah ekskul baru + menugaskan pembina dari user existing** (role `pembina_ekskul`); Waka tidak boleh mengubah OSIS; pembuatan akun user tetap admin | Halaman Organisasi (`/organizations`), admin boleh semua tipe organisasi |
| Penomoran & PDF (Fase 3) | Nomor dibuat saat **ACC final** mengikuti format pengaturan, urut padding minimal 3 digit, bulan/tahun dari `approved_at`; unduh PDF untuk **pembuat, Waka, dan Kepala Sekolah yang memberi ACC final** | `LetterNumberService` (transaksi + row lock) & `LetterPdfService` (DomPDF); tombol Cetak PDF oleh Waka menandai `dicetak` |
| Versi Laravel | **Laravel 12** (bukan 11 seperti brief §2) | Laravel 11.x terakhir terblokir advisory keamanan Composer `PKSA-7567-ypy7-f3yn` dan sudah EOL; Laravel 12 adalah versi yang didukung. API Breeze/Blade yang dipakai tidak berubah |
| Registrasi akun | Registrasi publik **dinonaktifkan** (`/register` → 404) | SIPS sistem internal: akun dibuat admin sekolah (menu admin pada Fase 5). Pengguna nonaktif ditolak saat login dan oleh Policy |

## Status & Fase

| Fase | Isi | Status |
|---|---|---|
| 1 — Fondasi | Laravel + Breeze + Tailwind, migration + model + seeder, role & Policy, layout dashboard per role | ✅ Selesai |
| 2 — Surat & alur inti (mode form) | CRUD surat, `LetterWorkflowService` (termasuk cabang kondisional Kepala Sekolah via `requires_principal`), review pembina OSIS / Waka / Kepala Sekolah, riwayat persetujuan, notifikasi in-app, pratinjau template | ✅ Selesai |
| 3 — Penomoran & cetak | `LetterNumberService`, template surat + kop, PDF dengan tanda tangan, tombol cetak/tandai dicetak | ✅ Selesai |
| 4 — Mode upload | Upload + validasi, unduh ber-otorisasi, lampiran | ✅ Selesai |
| 5 — Admin & pelengkap | CRUD user/organisasi/jenis surat, pengaturan, arsip + pencarian/filter, ekspor CSV | ✅ Selesai |
| 6 — Hardening | Test lanjutan, rate limit login, backup DB, panduan deploy, dokumentasi pengguna | ⏳ Menunggu konfirmasi |

Pertanyaan terbuka yang tersisa bersifat operasional, bukan penghalang coding:
file kop/tanda tangan asli diunggah admin lewat halaman Pengaturan, dan format
nomor dapat diubah di tempat yang sama bila ternyata berbeda dari default.

## Tampilan (design.md)

Seluruh antarmuka menerapkan [`design.md`](design.md): token warna tenang
(`canvas`/`surface`/`ink`/`brand`), Public Sans lokal, sidebar 240px +
topbar, dashboard berfokus antrean "Menunggu Anda", form berkelompok dengan
pratinjau langsung, detail surat kertas + **Lembar persetujuan** dengan cap
"Disetujui", badge status teks (mis. "Menunggu Waka", "Sudah dicetak"), toast
aksi, dan tabel yang menumpuk rapi di ponsel. Data contoh realistis untuk
pengujian tampilan ada di `SampleLetterSeeder` (hanya berjalan di
environment `local`).

## Yang sudah ada (Fase 1 + Fase 2 + Fase 3)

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
- **Surat mode form (Fase 2)**: buat draft → pratinjau template → ajukan →
  review berjenjang. `LetterWorkflowService` adalah satu-satunya tempat
  transisi status: transaksi + row lock + log `letter_approvals` +
  notifikasi in-app. ACC Waka pada jenis surat `requires_principal`
  diteruskan ke Kepala Sekolah; selain itu ACC Waka final. Revisi dari
  peninjau mana pun kembali ke pembuat, pengajuan ulang mengulang dari
  awal jalur (riwayat dipertahankan). Halaman: daftar surat (filter status
  & pencarian), detail dengan panel aksi sesuai role, riwayat, pratinjau,
  dan `/notifications`.
- **Organisasi** (`/organizations`, admin & waka): tambah/ubah organisasi
  (admin: semua tipe; waka: hanya ekskul) dan tugaskan pembina dari user
  existing (`pembina_ekskul` untuk ekskul, `pembina_osis` untuk OSIS).
  Pembina yang ditugaskan langsung bisa membuat surat untuk organisasi itu.
  Tidak ada hapus permanen — gunakan `is_active`.
- **Penomoran & cetak PDF (Fase 3)**: ACC final menerbitkan nomor surat
  resmi (format dari pengaturan, urut per tahun+jenis tanpa duplikat).
  Surat `disetujui`/`dicetak` dapat diunduh PDF-nya (A4, kop & tanda tangan
  dari pengaturan) oleh pembuat, Waka, dan Kepala Sekolah pemberi ACC
  final. Tombol **Cetak PDF** untuk Waka mengunduh PDF sekaligus menandai
  status `dicetak` beserta log `print` di riwayat.
- **Mode upload & lampiran (Fase 4)**: surat dapat diajukan sebagai file
  jadi PDF/DOC/DOCX (maks 5 MB, ringkasan sebagai deskripsi) tersimpan di
  disk privat dengan nama acak; unduhan file asli & lampiran lewat route
  ber-otorisasi (hak melihat surat). Lampiran tambahan (maks 5 file)
  tersedia untuk kedua mode dan dapat dihapus saat surat masih bisa
  diedit. Cetak surat upload oleh Waka mengunduh file asli.
- **Kelola pengguna & jenis surat (Fase 5, admin saja)**: CRUD akun
  (email/username unik, role, NIP/telepon, aktif/nonaktif, penugasan
  organisasi + posisi; admin tidak bisa menonaktifkan/menurunkan dirinya
  sendiri) dan CRUD jenis surat (kode unik, template, skema JSON, flag
  `requires_principal`, aktif/nonaktif).
- **Arsip & ekspor CSV**: daftar surat dapat difilter status, organisasi,
  jenis, rentang tanggal dibuat, dan pencarian judul — selalu dalam batas
  hak melihat pengguna. Tombol **Ekspor CSV** mengunduh hasil filter yang sama.
- **Halaman Pengaturan** (`/pengaturan`, role admin & waka): identitas
  sekolah, format nomor, nama/NIP Waka & Kepala Sekolah, dan unggah kop
  surat / tanda tangan Waka / tanda tangan Kepala Sekolah (placeholder
  sampai file asli diunggah).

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
php artisan storage:link   # agar gambar placeholder/kop bisa ditampilkan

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

| Email | Username | Role | Organisasi |
|---|---|---|---|
| `osis@sips.test` | `osis` | OSIS (pengurus) | OSIS |
| `pembina.osis@sips.test` | `pembina.osis` | Pembina OSIS | OSIS |
| `pembina.ekskul@sips.test` | `pembina.ekskul` | Pembina Ekskul | Ekskul Basket, IT Club |
| `waka@sips.test` | `waka` | Waka Kesiswaan | — |
| `kepsek@sips.test` | `kepsek` | Kepala Sekolah | — |
| `admin@sips.test` | `admin` | Admin | — |

Login menerima email **atau** username pada kolom yang sama.

## Test

```powershell
php artisan test
```

Mencakup test Breeze bawaan (auth/profil) plus:

- `tests/Feature/AuthorizationTest.php` — visibilitas per role (termasuk
  "OSIS tidak bisa membuka surat ekskul"), aturan buat/edit surat,
  permission review per status & role, user nonaktif tidak bisa login,
  login dengan username, username unik, registrasi publik nonaktif.
- `tests/Feature/WorkflowTest.php` — CRUD surat mode form + pratinjau,
  seluruh transisi status (submit jalur OSIS/ekskul, forward, ACC final
  Waka, ACC Waka → Kepala Sekolah bila `requires_principal`, ACC final
  Kepala Sekolah, revisi wajib catatan, tolak, pengajuan ulang dari awal
  jalur dengan riwayat utuh), penolakan transisi oleh role yang salah.
- `tests/Feature/OrganizationsTest.php` — Waka tambah ekskul + tugaskan
  pembina existing (pembina langsung bisa buat surat), Waka tidak bisa
  membuat/mengubah OSIS, admin bisa semua tipe, OSIS/pembina terlarang,
  kode unik, calon pembina harus user dengan role yang benar.
- `tests/Feature/LetterNumberTest.php` — format default & kustom dari
  pengaturan, urut per (tahun, jenis), Romawi, padding >999, keunikan nomor.
- `tests/Feature/PdfPrintingTest.php` — unduh PDF hanya surat final oleh
  pembuat/Waka/Kepsek ACC-final, cetak menandai `dicetak` + log, cetak
  kedua ditolak, surat upload tidak dirender PDF.
- `tests/Feature/UploadLetterTest.php` — buat surat upload (PDF/DOCX),
  penolakan ekstensi & >5 MB, unduh file/lampiran ber-otorisasi, lampiran
  tambah/hapus, ganti file saat edit, alur penuh upload sampai dicetak.
- `tests/Feature/AdminUsersTest.php` — CRUD user khusus admin, penugasan
  organisasi/posisi, login akun baru, kunci akun-sendiri, keunikan email/username.
- `tests/Feature/AdminLetterTypesTest.php` — CRUD jenis surat khusus admin,
  flag `requires_principal`, skema JSON valid, kode unik huruf besar.
- `tests/Feature/LetterArchiveTest.php` — filter arsip gabungan, filter
  tidak memperluas visibilitas, ekspor CSV sesuai filter & hak akses.
- `tests/Feature/SettingsTest.php` — halaman Pengaturan hanya admin/waka,
  ubah teks, unggah kop/tanda tangan (dan penolakan non-gambar), default
  placeholder.
- `tests/Feature/DashboardTest.php` — dashboard tampil untuk semua role,
  surat terbaru yang terlihat sesuai hak akses.
- `tests/Feature/SeederTest.php` — data demo per role & idempotensi seeder.
