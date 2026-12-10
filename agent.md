# agent.md — SIPS (Sistem Perizinan Surat) SMKN 1 Surabaya

> Brief proyek untuk AI coding agent (Claude Code, dll). Baca seluruh file ini sebelum menulis kode. Bagian bertanda **[ASUMSI]** bisa diubah oleh pemilik proyek.
>
> **Tampilan:** sebelum mengubah UI apa pun, baca [`design.md`](design.md) — token warna/tipografi, shell sidebar, komponen, dan rancangan per halaman di sana mengikat. Implementasinya sudah diterapkan ke seluruh halaman (terverifikasi screenshot 1280px dan 375px).
>
> **Diperbarui 10 Desember 2026** sesuai keputusan pemilik proyek:
> (1) Kepala Sekolah hanya untuk jenis surat tertentu — flag `letter_types.requires_principal`
> (default `false`); bila `true`, ACC Waka dilanjutkan ke role `kepala_sekolah`
> (status `diajukan_ke_kepsek`) sebelum disetujui.
> (2) Kop surat & tanda tangan memakai gambar **placeholder**; admin mengunggah
> file asli lewat halaman **Pengaturan**.
> (3) Kolom `users.username` (unik) ditambahkan; login boleh memakai **email atau username**.
> (4) Versi Laravel yang dipakai **12** (bukan 11 — lihat §2).
> (5) **Waka dapat menambah organisasi ekskul baru dan menugaskan pembina dari
> user yang sudah ada** (role `pembina_ekskul`); Waka tidak boleh mengubah
> organisasi OSIS, dan pembuatan akun user baru tetap wewenang admin.
> (6) Fase 3 selesai dengan default: unduh PDF untuk pembuat + Waka +
> Kepala Sekolah yang memberi ACC final; urut padding minimal 3 digit;
> bulan/tahun nomor dari tanggal ACC final.
> (7) Mode upload (Fase 4) tersimpan di disk privat `local`
> (`letters/{id}/surat-{acak}`), lampsiran sebagai `lampiran-{acak}`;
> unduhan file asli/lampiran lewat route ber-otorisasi (`downloadFile` =
> hak melihat surat). Maks 5 MB per file, maks 5 lampiran.
> Status implementasi: Fase 1–5 selesai; Fase 6 menunggu konfirmasi (lihat §11).

## 1. Ringkasan Proyek

Website internal SMKN 1 Surabaya untuk pengajuan dan persetujuan surat kegiatan oleh **OSIS** dan **ekskul**. Pengaju mengirim surat lewat website, surat melewati jalur persetujuan sesuai asalnya, dan **Waka Kesiswaan** memberi ACC lalu mencetak surat yang disetujui. Untuk jenis surat tertentu (lihat §4), ACC Waka diteruskan ke **Kepala Sekolah** sebagai ACC final.

Tujuan utama: menggantikan proses surat kertas/chat yang tercecer dengan alur yang tercatat, bisa dilacak statusnya, dan mudah dicetak.

## 2. Tech Stack

- **Backend**: Laravel 12 (PHP 8.2+) — *deviasi dari brief awal (Laravel 11): rilis 11.x terakhir terblokir advisory keamanan Composer `PKSA-7567-ypy7-f3yn` dan sudah EOL; Laravel 12 adalah versi yang didukung.*
- **Auth**: Laravel Breeze (Blade) — login memakai **email atau username** + password. Registrasi publik **dinonaktifkan**; akun dibuat admin sekolah.
- **Role & permission**: kolom `role` pada `users` + Policy/Gate (sederhana). Spatie Permission tidak wajib.
- **Frontend**: Blade + Tailwind CSS + Alpine.js (opsional Livewire untuk tabel/filter)
- **Database**: MySQL 8 / MariaDB
- **PDF**: `barryvdh/laravel-dompdf` untuk generate surat dari template
- **Penyimpanan file**: disk `local`/`public` Laravel (upload PDF/DOCX, lampiran, tanda tangan, kop surat)
- **Testing**: Pest atau PHPUnit (minimal feature test untuk alur status dan otorisasi)

## 3. Role Pengguna

| Role (`users.role`) | Siapa | Hak utama |
|---|---|---|
| `osis` | Pengurus OSIS | Buat/edit/ajukan surat OSIS, lihat status surat milik OSIS |
| `pembina_osis` | Guru pembina OSIS | Review surat OSIS: teruskan ke Waka, minta revisi, atau tolak |
| `pembina_ekskul` | Guru pembina satu/lebih ekskul | Buat dan ajukan surat kegiatan ekskul yang dibinanya, langsung ke Waka |
| `waka_kesiswaan` | Waka Kesiswaan | ACC/tolak/minta revisi semua surat, teruskan ke Kepala Sekolah bila jenis surat mensyaratkannya, cetak surat yang di-ACC, kelola tanda tangan & nomor surat, **tambah/ubah organisasi ekskul dan tugaskan pembina dari user yang sudah ada** (tidak boleh mengubah OSIS; tidak membuat akun user baru) |
| `kepala_sekolah` | Kepala Sekolah | ACC final / revisi / tolak surat yang diteruskan Waka (hanya jenis surat dengan `requires_principal = true`) |
| `admin` | Operator (mis. pengurus IT club) | Kelola akun, daftar ekskul, template surat, pengaturan sekolah termasuk unggah kop surat & tanda tangan asli. Tidak ikut menyetujui surat |

Aturan akses:
- Pengguna hanya melihat surat milik organisasinya. `waka_kesiswaan` dan `kepala_sekolah` (dan `admin` untuk keperluan operasional) melihat semua. `pembina_osis` melihat surat OSIS saja.
- Semua pengecekan akses lewat **Policy**, bukan hanya menyembunyikan menu.
- User nonaktif (`is_active = false`) ditolak saat login dan oleh Policy.

## 4. Alur Persetujuan (Workflow)

### 4.1 Jalur OSIS
```
OSIS buat surat (draft)
   → OSIS ajukan                      status: diajukan_ke_pembina
   → Pembina OSIS review
        ├─ teruskan ke Waka           status: diajukan_ke_waka
        ├─ minta revisi               status: revisi   (kembali ke OSIS)
        └─ tolak                      status: ditolak
   → Waka Kesiswaan review
        ├─ ACC                        status: diajukan_ke_kepsek bila letter_types.requires_principal = true,
        │                                   selain itu status: disetujui
        ├─ minta revisi               status: revisi   (kembali ke pembuat; setelah diperbaiki, ulang dari awal jalurnya)
        └─ tolak                      status: ditolak
   → Kepala Sekolah review (hanya bila requires_principal = true)
        ├─ ACC                        status: disetujui
        ├─ minta revisi               status: revisi
        └─ tolak                      status: ditolak
   → Waka cetak surat                 status: dicetak  (penanda sudah dicetak; PDF diunduh)
```

### 4.2 Jalur Ekskul
```
Pembina Ekskul buat surat (draft)
   → ajukan                           status: diajukan_ke_waka
   → Waka Kesiswaan review
        ├─ ACC                        status: diajukan_ke_kepsek bila requires_principal = true,
        │                                   selain itu status: disetujui
        ├─ minta revisi / tolak       status: revisi / ditolak
        └─ (bila diteruskan) Kepala Sekolah review → ACC final / revisi / tolak
   → Waka cetak PDF → status: dicetak
```

### 4.3 Status surat (enum `letters.status`)
`draft`, `diajukan_ke_pembina`, `diajukan_ke_waka`, `diajukan_ke_kepsek`, `revisi`, `disetujui`, `ditolak`, `dicetak`

### 4.4 Aturan penting
- Transisi status **hanya** lewat satu service class (`LetterWorkflowService`), bukan diubah langsung di controller.
- Setiap transisi wajib mencatat baris di `letter_approvals` (siapa, aksi, catatan, waktu).
- Catatan **wajib** diisi saat `revisi` atau `ditolak` (divalidasi di Form Request **dan** di service).
- Surat yang sudah `disetujui`/`dicetak` tidak bisa diedit. Jika perlu perubahan, buat surat baru atau (opsional) Waka membuka kembali ke `revisi` dengan alasan.
- Saat `revisi` lalu diajukan ulang, jalur kembali ke awal sesuai asal surat (OSIS → pembina OSIS lagi; ekskul → Waka). Simpan riwayatnya, jangan hapus.
- **Langkah Kepala Sekolah bersifat kondisional per jenis surat**: ditentukan kolom `letter_types.requires_principal` (default `false`). Bila `false`, ACC Waka adalah final. Bila `true`, ACC Waka berstatus `diajukan_ke_kepsek` (aksi tercatat `forward`) dan hanya ACC Kepala Sekolah yang menjadikan surat `disetujui`.
- Nomor surat resmi dibuat **saat ACC final** (oleh Waka, atau Kepala Sekolah bila `requires_principal`), bukan saat pengajuan (lihat bagian 6). ACC Waka pada jenis `requires_principal` belum membuat nomor.
- PDF surat final boleh diunduh pembuat, Waka, dan Kepala Sekolah yang memberi ACC final (`approved_by`). Tombol **Cetak PDF** (Waka, status `disetujui`) mengunduh PDF sekaligus mencatat status `dicetak` + log `print` lewat `LetterWorkflowService`; pengunduhan ulang setelah `dicetak` tetap boleh bagi yang berhak.

## 5. Cara Membuat Surat (dua mode)

Kolom `letters.mode` bernilai `form` atau `upload`.

### Mode A — Form + template otomatis (`form`) — *terimplementasi Fase 2*
- Pengaju mengisi form: jenis surat, judul/nama kegiatan, tanggal & waktu, tempat, deskripsi/tujuan, peserta/jumlah, anggaran (opsional), penanggung jawab, lampiran (opsional — upload lampiran pada Fase 4).
- Sistem merender surat dari **template Blade** sesuai `letter_types` lalu menampilkan **pratinjau** sebelum diajukan. Template dasar untuk 4 jenis surat awal sudah dibuat (`resources/views/letters/templates/`); kop & blok tanda tangan dibaca dari `settings`.
- Setelah ACC final, Waka dapat mengunduh/mencetak PDF yang sudah berisi nomor surat, tanggal, kop surat, dan tanda tangan Waka/Kepala Sekolah (`LetterPdfService`, DomPDF).
- Data isian disimpan terstruktur di `letters.content` (JSON) agar template bisa dirender ulang.

### Mode B — Upload file (`upload`) — *terimplementasi Fase 4*
- Pengaju mengunggah surat jadi (PDF, DOC/DOCX; maks 5 MB **[ASUMSI]**) disertai metadata minimal: jenis surat, judul kegiatan, tanggal kegiatan, ringkasan.
- File disimpan di storage privat — disk `local`, path `letters/{id}/surat-{random}.{ext}` — dan diakses lewat route ber-otorisasi (`GET /letters/{letter}/file`, policy `downloadFile` = hak melihat surat), bukan URL publik langsung. Nama file asli tidak dipakai sebagai nama tersimpan.
- Siapa pun yang berhak melihat surat (pembuat, pembina terkait, peninjau, Waka/Kepsek) dapat mengunduh file asli untuk peninjauan; tombol **Cetak** Waka pada surat upload mengunduh file asli sekaligus menandai `dicetak`. Nomor surat tampil di sistem (detail surat) setelah ACC final; penempelan tanda tangan otomatis pada file upload tidak termasuk MVP.
- **Lampiran tambahan** (semua mode): maks 5 file, PDF/DOC/DOCX maks 5 MB per file, disk `local` sebagai `lampiran-{random}`, terdaftar di `letter_attachments`, dapat diunduh ber-otorisasi dan dihapus pembuat saat surat masih bisa diedit.

### Jenis surat awal (`letter_types`) — nilai awal seeder **[ASUMSI]**
1. Surat izin kegiatan — kode `IZN`, `requires_principal = true`
2. Surat permohonan dana/peminjaman fasilitas — kode `DANA`, `requires_principal = true`
3. Surat dispensasi siswa — kode `DISP`, `requires_principal = false`
4. Surat undangan/pemberitahuan — kode `UND`, `requires_principal = false`

Template dan flag `requires_principal` bisa diubah admin belakangan (CRUD jenis surat pada Fase 5).

## 6. Penomoran Surat

- Format default: `{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}`, contoh `012/IZN/OSIS/XII/2026`.
- Nomor urut dihitung per (tahun, jenis surat) di tabel `letter_number_sequences`, diambil dalam **DB transaction dengan row lock** agar tidak ada nomor ganda (`LetterNumberService`).
- Format bisa diubah lewat `settings`. Nomor dibuat saat **ACC final**, di dalam transaksi approval yang sama. Urut memakai padding minimal 3 digit (nilai >999 ditulis apa adanya); bulan/tahun berasal dari tanggal ACC final (`approved_at`).

## 7. Struktur Database

> Gunakan migration Laravel. Semua tabel punya `id` bigint, `timestamps`. Foreign key dengan index. Gunakan `softDeletes` pada `letters`.

### `users`
| Kolom | Tipe | Catatan |
|---|---|---|
| name | string | |
| email | string unique | bisa dipakai login |
| password | string | |
| username | string nullable unique | bisa dipakai login sebagai alternatif email; seeder/factory/admin selalu mengisinya untuk akun baru |
| role | enum(`osis`,`pembina_osis`,`pembina_ekskul`,`waka_kesiswaan`,`kepala_sekolah`,`admin`) | |
| nip | string nullable | untuk guru |
| phone | string nullable | |
| is_active | boolean default true | |

### `organizations`
| Kolom | Tipe | Catatan |
|---|---|---|
| name | string | "OSIS", "Ekskul Basket", "IT Club", dst |
| type | enum(`osis`,`ekskul`) | |
| code | string unique | dipakai di nomor surat, mis. `OSIS`, `ITC` |
| description | text nullable | |
| is_active | boolean | |

### `organization_user` (pivot)
| Kolom | Tipe | Catatan |
|---|---|---|
| organization_id | FK | |
| user_id | FK | |
| position | enum(`pembina`,`pengurus`) | |

- Satu `pembina_ekskul` bisa membina lebih dari satu ekskul. Satu ekskul bisa punya lebih dari satu pembina.
- Akun `osis` dihubungkan ke organisasi bertipe `osis`.

### `letter_types`
| Kolom | Tipe | Catatan |
|---|---|---|
| name | string | |
| code | string unique | mis. `IZN` |
| template_view | string nullable | nama Blade template untuk mode form |
| form_schema | json nullable | field tambahan per jenis surat |
| is_active | boolean | |
| requires_principal | boolean default false | bila true, setelah ACC Waka surat lanjut ke Kepala Sekolah (`diajukan_ke_kepsek`) sebelum `disetujui` |

### `letters`
| Kolom | Tipe | Catatan |
|---|---|---|
| organization_id | FK | asal surat |
| letter_type_id | FK | |
| created_by | FK users | pembuat |
| mode | enum(`form`,`upload`) | |
| title | string | judul/nama kegiatan |
| content | json nullable | isian form (mode form) |
| file_path | string nullable | file upload (mode upload) |
| activity_date_start | date nullable | |
| activity_date_end | date nullable | |
| location | string nullable | |
| status | enum (lihat 4.3) | index |
| current_step | enum(`pembina`,`waka`,`kepsek`) nullable | siapa yang sedang memegang |
| letter_number | string nullable unique | diisi saat ACC final |
| approved_at | datetime nullable | terisi saat ACC final |
| approved_by | FK users nullable | Waka, atau Kepala Sekolah bila `requires_principal` |
| printed_at | datetime nullable | |
| submitted_at | datetime nullable | |
| deleted_at | softDeletes | |

### `letter_approvals` (riwayat/log persetujuan)
| Kolom | Tipe | Catatan |
|---|---|---|
| letter_id | FK | |
| actor_id | FK users | |
| action | enum(`submit`,`forward`,`approve`,`revise`,`reject`,`print`,`resubmit`) | ACC Waka pada jenis `requires_principal` dicatat sebagai `forward` |
| from_status | string | |
| to_status | string | |
| note | text nullable | wajib untuk `revise`/`reject` |

### `letter_attachments`
| Kolom | Tipe | Catatan |
|---|---|---|
| letter_id | FK | |
| file_path | string | |
| original_name | string | |
| mime | string | |
| size | unsigned int | |

### `letter_number_sequences`
| Kolom | Tipe | Catatan |
|---|---|---|
| year | smallint | |
| letter_type_id | FK | |
| last_number | unsigned int | unique (year, letter_type_id) |

### `settings` (key–value)
Isi awal: `school_name`, `school_address`, `kop_surat_path`, `waka_name`, `waka_nip`, `waka_signature_path`, `kepsek_name`, `kepsek_nip`, `kepsek_signature_path`, `letter_number_format`.

- `kop_surat_path`, `waka_signature_path`, `kepsek_signature_path` awalnya menunjuk **gambar placeholder** (`settings/kop-surat-placeholder.png`, `settings/tanda-tangan-placeholder.png` di disk `public`; sumbernya di `resources/placeholders/`).
- Admin (dan Waka) mengunggah file asli lewat halaman **Pengaturan** (`/pengaturan`, hanya role `admin`/`waka_kesiswaan`); file lama non-placeholder dihapus. Seeder memakai `firstOrCreate` agar unggahan admin tidak tertimpa placeholder saat seeding ulang.

### `notifications`
Pakai tabel notifikasi bawaan Laravel. Notifikasi in-app (`App\Notifications\LetterWorkflowNotification`) saat: surat diajukan ke Anda (Pembina OSIS/Waka/Kepala Sekolah), diteruskan ke Anda, direvisi, ditolak, atau disetujui. Halaman `/notifications` untuk membaca & menandai dibaca.

## 8. Fitur per Halaman

**Semua role**: login (email/username), logout, dashboard ringkas, daftar notifikasi, profil/ganti password.

**OSIS**
- Dashboard: jumlah surat per status
- Buat surat (mode form+pratinjau, atau upload file) → simpan draft → ajukan; lampiran opsional
- Daftar surat milik OSIS + detail + riwayat persetujuan
- Edit/ajukan ulang saat status `draft` atau `revisi`

**Pembina OSIS**
- Antrean surat berstatus `diajukan_ke_pembina` (di daftar surat terfilter status)
- Detail surat → teruskan / revisi / tolak (dengan catatan)

**Pembina Ekskul**
- Pilih ekskul binaan saat membuat surat
- Buat → ajukan → pantau status (sama seperti OSIS, tanpa langkah pembina)

**Waka Kesiswaan**
- Antrean surat `diajukan_ke_waka` (filter: status, pencarian judul)
- Detail → ACC (final, atau teruskan ke Kepala Sekolah bila `requires_principal`) / revisi / tolak
- Cetak/unduh PDF surat disetujui, tandai `dicetak`
- Arsip semua surat dengan pencarian dan filter *(pencarian dasar sudah ada; arsip lengkap Fase 5)*
- Halaman Pengaturan: unggah kop/tanda tangan, ubah nama/NIP/format nomor
- Halaman Organisasi: tambah/ubah **ekskul**, tugaskan pembina dari user existing role `pembina_ekskul` (ditarik dari Fase 5 atas keputusan pemilik proyek)

**Kepala Sekolah**
- Antrean surat `diajukan_ke_kepsek`
- Detail → ACC final / revisi / tolak (dengan catatan)

**Admin**
- CRUD user (admin saja: nama/email/username unik, kata sandi, role, NIP/telepon, aktif/nonaktif, penugasan organisasi+posisi; admin tidak dapat menonaktifkan/menurunkan dirinya sendiri)
- CRUD organisasi & penugasan pembina (admin/Waka — lihat §8 Waka)
- CRUD jenis surat (admin saja: kode unik, template, skema form JSON, flag `requires_principal`, aktif/nonaktif — tanpa hapus permanen)
- Pengaturan sekolah, kop surat, tanda tangan Waka & Kepala Sekolah, format nomor (halaman Pengaturan)
- Arsip: daftar surat dengan filter status/organisasi/jenis/tanggal dibuat/pencarian judul (tetap dibatasi hak melihat) dan **ekspor CSV** sesuai filter

## 9. Struktur Kode yang Diharapkan

```
app/
  Enums/            LetterStatus, LetterMode, UserRole, ApprovalAction, LetterStep, OrganizationType, OrganizationPosition
  Models/           User, Organization, Letter, LetterType, LetterApproval, LetterAttachment, LetterNumberSequence, Setting
  Policies/         LetterPolicy, SettingPolicy
  Services/         LetterWorkflowService, LetterNumberService, LetterPdfService (semua selesai)
  Notifications/    LetterWorkflowNotification
  Http/Controllers/ LetterController, ApprovalController, NotificationController, DashboardController, Admin\SettingController, Admin\OrganizationController, Admin\UserController, Admin\LetterTypeController
  Http/Requests/    LetterFormRequest, StoreLetterRequest, UpdateLetterRequest, TransitionRequest, Admin\UpdateSettingsRequest
resources/views/
  letters/templates/ (template Blade per jenis surat + partials kop/isi/tanda-tangan; dipakai pratinjau dan DomPDF Fase 3)
  letters/           index, _form, create, edit, show, preview, partials/review-actions
  notifications/     index
  settings/          edit (Pengaturan)
  placeholders/      kop-surat.png, tanda-tangan.png (sumber gambar placeholder)
database/seeders/   RoleUserSeeder, OrganizationSeeder, LetterTypeSeeder, SettingSeeder
tests/Feature/      WorkflowTest, LetterNumberTest, PdfPrintingTest, AuthorizationTest, DashboardTest, SettingsTest, OrganizationsTest, SeederTest
```

## 10. Aturan untuk Agent

1. Kerjakan **per fase** (bagian 11). Jangan loncat fase, dan berhenti untuk konfirmasi di akhir tiap fase.
2. Jangan ubah `letters.status` di luar `LetterWorkflowService`.
3. Semua validasi lewat Form Request. Semua akses lewat Policy.
4. File upload: validasi mime dan ukuran, simpan di disk privat, nama file di-randomize, unduh lewat controller ber-otorisasi. (Khusus kop/tanda tangan di halaman Pengaturan: disk `public` folder `settings/`, divalidasi image maks 2 MB.)
5. Gunakan Eloquent dan eager loading (hindari N+1). Gunakan transaksi untuk transisi status + log + penomoran.
6. Bahasa antarmuka: **Bahasa Indonesia**. Nama kode/tabel/kolom: Inggris seperti di dokumen ini.
7. Jangan hardcode kredensial. Seeder berisi akun demo satu per role, dengan password dari `.env` atau dicetak saat seed.
8. Tulis feature test untuk setiap transisi status dan untuk akses lintas role (mis. OSIS tidak bisa membuka surat ekskul).
9. Jika ada bagian ambigu atau bertanda **[ASUMSI]** yang berdampak besar, tanyakan dulu, jangan menebak.
10. Langkah Kepala Sekolah **selalu** mengikuti `letter_types.requires_principal` — jangan hardcode status `diajukan_ke_kepsek` untuk semua surat.
11. Login menerima email **atau** username (`users.username` unik); field form login tetap bernama `email` dengan validasi string (bukan format email).

## 11. Fase Pengembangan

**Fase 1 — Fondasi**: install Laravel + Breeze + Tailwind, migration + model + seeder, role & Policy, layout dashboard per role. ✅ Selesai (termasuk penyesuaian: `username`, `requires_principal`, placeholder kop/tanda tangan, halaman Pengaturan).

**Fase 2 — Surat & alur inti (mode form)**: CRUD surat, `LetterWorkflowService` (termasuk cabang kondisional Kepala Sekolah via `requires_principal`), review pembina OSIS, review Waka, review Kepala Sekolah, riwayat persetujuan, notifikasi in-app, pratinjau template. ✅ Selesai.

**Fase 3 — Penomoran & cetak**: `LetterNumberService`, template surat + kop final dari `settings`, generate PDF dengan tanda tangan Waka/Kepala Sekolah, tombol cetak/tandai dicetak. ✅ Selesai.

**Fase 4 — Mode upload**: upload + validasi, unduh ber-otorisasi, lampiran tambahan. ✅ Selesai.

**Fase 5 — Admin & pelengkap**: CRUD user/jenis surat (termasuk flag `requires_principal`), pengaturan, arsip + pencarian/filter, ekspor daftar surat (CSV). ✅ Selesai. *(Halaman Organisasi untuk admin/Waka dengan penugasan pembina existing dikerjakan lebih awal.)*

**Fase 6 — Hardening**: test, rate limit login, backup DB, panduan deploy (VPS/hosting Laravel), dokumentasi pengguna singkat.

## 12. Di Luar Cakupan MVP

Tanda tangan digital tersertifikasi, integrasi WhatsApp/email, penempelan tanda tangan otomatis pada file upload, multi-sekolah, aplikasi mobile.

## 13. Pertanyaan Terbuka — status

1. Format nomor surat resmi sekolah — **terjawab**: default `{urut}/{kode_jenis}/{kode_org}/{bulan_romawi}/{tahun}`, dapat diubah lewat Pengaturan.
2. Akun `admin` terpisah — **terjawab**: ya, terpisah dari Waka; tidak ikut menyetujui surat.
3. Persetujuan Kepala Sekolah — **terjawab**: hanya untuk jenis surat tertentu via `letter_types.requires_principal` (default `false`).
4. Jenis surat yang paling sering diajukan — **terjawab sementara**: 4 jenis awal §5 dengan flag awal (`IZN` & `DANA` = true; `DISP` & `UND` = false); admin dapat mengubah lewat CRUD jenis surat (Fase 5).
5. Surat direvisi kembali ke mana — **terjawab**: ulang dari awal jalur asal surat (OSIS → Pembina OSIS; ekskul → Waka).
6. Kop surat & tanda tangan — **terjawab**: placeholder dipakai sekarang; file asli diunggah admin lewat halaman Pengaturan.
7. Login username — **terjawab**: kolom `users.username` unik ditambahkan; login boleh email atau username.
