# design.md — Panduan Tampilan SIPS (Sistem Perizinan Surat) SMKN 1 Surabaya

> Lengkapi `agent.md`. Baca file ini sebelum mengubah tampilan apa pun. Tujuan: tampilan yang rapi, tenang, dan terasa seperti sistem administrasi sekolah yang serius, bukan template generik.
>
> **Status implementasi (10 Desember 2026):** panduan ini sudah diterapkan ke seluruh tampilan — token & Public Sans di `tailwind.config.js`/`app.css`, shell sidebar, login dua kolom, dashboard antrean, daftar surat, form dengan pratinjau langsung, detail surat dengan lembar persetujuan, notifikasi, cetak A4, dan halaman admin. Seed contoh realistis ada di `SampleLetterSeeder` (hanya environment local).

## 1. Konteks Desain

- **Subjek**: administrasi surat resmi sekolah (pengajuan, pemeriksaan, persetujuan, cetak).
- **Pengguna**: pengurus OSIS (siswa), guru pembina, Waka Kesiswaan, admin. Banyak yang tidak terbiasa dengan aplikasi rumit, dan sebagian memakai ponsel.
- **Tugas utama tiap halaman**: pengaju cepat membuat dan memantau surat, penyetuju cepat melihat apa yang menunggu keputusannya, Waka bisa mencetak tanpa langkah berlebih.
- **Karakter**: tertib, tepercaya, mudah dibaca. Mengambil rasa dari dokumen resmi: kertas, kop surat, lembar disposisi, cap persetujuan.

## 2. Hal Yang Dilarang (ciri "AI slop")

- Warna neon, gradien sebagai hiasan, efek glow, glassmorphism, bayangan tebal berwarna.
- Latar hitam pekat dengan satu aksen terang. Latar krem dengan aksen terakota.
- Semua konten dipotong jadi kartu identik dengan radius dan bayangan yang sama.
- Empat kartu statistik berderet dengan angka besar dan ikon di dashboard.
- Label huruf kapital semua dengan jarak huruf lebar di atas setiap judul.
- Tanda panah `→` di setiap tombol/tautan. Teks dipisah titik tengah (`A · B · C`).
- Emoji sebagai ikon. Ilustrasi dekoratif yang tidak membawa informasi.
- Animasi masuk (fade/slide-up) di tiap bagian, efek hover mengangkat kartu.
- Penomoran `01 / 02 / 03` pada konten yang bukan urutan.
- Kata "Submit", "Dashboard Overview", copy bergaya promosi. Gunakan bahasa Indonesia yang lugas.

## 3. Token Desain

### Warna
| Nama | Hex | Pemakaian |
|---|---|---|
| `canvas` | `#F2F3F0` | latar halaman |
| `surface` | `#FFFFFF` | panel, tabel, form |
| `ink` | `#1D2528` | teks utama |
| `muted` | `#5B666B` | teks sekunder, label |
| `line` | `#D9DDD8` | garis, border |
| `brand` | `#1F5A4B` | tombol utama, tautan aktif, fokus |
| `brand-hover` | `#184A3D` | hover tombol utama |
| `brand-tint` | `#E4EEEA` | menu aktif, baris terpilih |

### Warna status (latar lembut + teks gelap, kontras minimal 4.5:1)
| Status | Latar | Teks |
|---|---|---|
| draft | `#ECEEEC` | `#4A5458` |
| diajukan (pembina/waka) | `#E2EAF4` | `#2D4A75` |
| revisi | `#F7ECD3` | `#7A5410` |
| disetujui | `#DDEEE3` | `#1F5A3B` |
| ditolak | `#F5DFDC` | `#8E3029` |
| dicetak | `#E7E4F0` | `#4B4278` |

Status selalu ditampilkan sebagai teks (bukan warna saja), contoh: "Menunggu pembina", "Menunggu Waka", "Perlu revisi", "Disetujui", "Ditolak", "Sudah dicetak". Label ini diimplementasikan di `LetterStatus::label()`.

### Tipografi
- **UI**: Public Sans (400, 500, 600), dipasang lewat `@fontsource/public-sans` agar tidak bergantung internet sekolah.
- **Dokumen surat** (pratinjau dan cetak): `"Times New Roman", Tinos, serif`, 12pt pada PDF, line-height 1.5.
- Skala (px): 12 / 14 / 16 / 20 / 24 / 30. Teks isi 14, tabel 14, judul halaman 24 (600) mengikuti skala; judul panel 16 (600).
- Gunakan sentence case di seluruh antarmuka. Lebar baris teks panjang maksimal 70 karakter.

### Bentuk dan jarak
- Radius: **4px** (badge, input kecil), **6px** (tombol, input, panel).
- Border 1px `line` sebagai pemisah utama. Bayangan hanya untuk dropdown dan modal (`0 8px 24px rgba(29,37,40,.12)`, token `shadow-dropdown`).
- Jarak kelipatan 4. Padding panel 20-24px. Lebar konten maksimal 1200px (`max-w-shell`).
- Ikon: satu set stroke sederhana, ukuran 16-20px, selalu disertai teks pada aksi penting.

Token Tailwind terpasang di `tailwind.config.js` dengan nama yang sama.

## 4. Layout Aplikasi

- **Shell**: sidebar kiri lebar 240px berlatar `surface` dengan border kanan `line`; konten di atas `canvas`. Bar atas tipis (56px) berisi judul halaman, lonceng notifikasi, dan menu akun.
- Sidebar memuat logo/nama sekolah di atas, menu sesuai peran, dan menu aktif memakai `brand-tint` dengan teks `brand`.
- Di bawah 1024px sidebar menjadi laci yang dibuka dari tombol menu. Di bawah 640px tabel aplikasi berubah menjadi daftar bertumpuk tanpa scroll horizontal (tabel dokumen surat tidak ikut berubah).
- Rata kiri untuk hampir semua konten. Tengah hanya untuk halaman login dan kondisi kosong.

## 5. Komponen

**Tombol**: utama (isi `brand`, teks putih), sekunder (border `line`, teks `ink`), bahaya (border dan teks `#8E3029`). Tinggi 36px (40px di ponsel, antara lain bar aksi form). Maksimal satu tombol utama per area. Teks tombol kata kerja spesifik: "Ajukan surat", "Simpan draft", "Teruskan ke Waka", "Minta revisi", "Setujui", "Tolak", "Cetak surat". Diimplementasikan sebagai Blade component (`primary-button`, `secondary-button`, `danger-button`).

**Form**: label di atas input (14px, 500), teks bantuan di bawah input (12px, `muted`), error di bawah input berwarna `#8E3029`. Input tinggi 40px, border `line`, fokus ring 2px `brand`. Field panjang dikelompokkan dengan judul bagian dan garis pemisah.

**Tabel**: header 13px `muted` (bukan huruf kapital), garis antarbaris `line`, hover baris `#F7F8F6`, kolom status memakai badge (`x-status-badge`), aksi berupa tautan teks di kolom terakhir. Filter dan pencarian di atas tabel, paginasi sederhana.

**Badge status**: tinggi 24px, radius 4px, padding 8px (horizontal), teks 12px (500), warna sesuai tabel status.

**Notifikasi aksi**: toast kecil di kanan bawah (layout aplikasi), hilang sendiri setelah 4 detik. Tindakan merusak memakai modal/konfirmasi yang menyebut nama surat.

**Kondisi kosong**: satu kalimat situasi dan satu tombol tindakan, tanpa ilustrasi.

## 6. Rancangan Halaman

### Login
Dua kolom pada layar lebar. Kiri: nama "SIPS", keterangan satu kalimat, form login (username/email, password, tombol "Masuk"). Kanan: panel sedikit lebih gelap berisi kertas surat HTML/CSS dengan kop dan cap "Disetujui". Di ponsel hanya kolom form.

### Dashboard
- Atas: **Menunggu Anda** — surat yang perlu diproses peran tersebut (atau yang perlu direvisi untuk pengaju), terlama di atas.
- Ringkasan jumlah per status berupa **satu baris** dengan pemisah vertikal tipis; tiap item bisa diklik untuk memfilter daftar surat.
- Di bawahnya: aktivitas terbaru berupa daftar teks sederhana dan surat terbaru.

### Daftar surat
Bar filter di atas, tabel kolom: judul kegiatan, jenis, organisasi, tanggal kegiatan, status, diperbarui. Tombol utama "Buat surat" di kanan atas. Untuk peninjau, menu **Antrean** membuka daftar berstatus menunggu dengan urutan terlama di atas.

### Buat/ubah surat
Tab sederhana "Isi formulir" / "Unggah file". Form satu kolom maksimal 720px berkelompok (Informasi surat, Waktu dan tempat, Isi surat, Penanggung jawab, File surat, Lampiran). Di sisi kanan layar lebar, pratinjau surat langsung (mode formulir). Tombol bawah melekat: "Simpan draft"/"Simpan perubahan" (sekunder) dan "Ajukan surat" (utama, langsung mengajukan).

### Detail surat
- **Kiri**: surat sebagai kertas putih di atas `canvas`, font surat, kop sekolah, nomor surat, isi, area tanda tangan. Mode upload menampilkan metadata dan unduhan file asli.
- **Kanan (menempel saat scroll)**: panel **Lembar persetujuan** gaya disposisi dengan langkah vertikal Pengaju/Pembina OSIS/Waka Kesiswaan/Kepala Sekolah (bila berlaku), ditandai selesai/sedang menunggu/belum, disertai nama pelaku, aksi, tanggal, catatan; ringkasan nomor & tanggal; di bawahnya panel aksi sesuai peran.
- Surat disetujui menampilkan **cap "Disetujui"** kecil bertanggal di lembar persetujuan (HTML/CSS, `#1F5A3B`, border 2px, miring 3 derajat).
- Riwayat persetujuan lengkap tampil di bawah grid.

### Antrean pembina/Waka/Kepala Sekolah
Sama dengan daftar surat terfilter status menunggu, terlama di atas, klik baris membuka detail.

### Notifikasi
Daftar teks dengan titik kecil `brand` untuk yang belum dibaca, tombol "Tandai semua sudah dibaca".

### Cetak surat
PDF A4 tanpa elemen aplikasi, margin 2,5 cm (`@page` di `LetterPdfService`), font surat, kop dan tanda tangan sesuai pengaturan. Pratinjau browser menyembunyikan shell saat dicetak (`@media print`).

### Admin
Tabel CRUD standar (pengguna, organisasi, jenis surat) dan halaman pengaturan sekolah dengan unggah kop dan tanda tangan (pratinjau gambar di samping/di atas form).

## 7. Gerak dan Aksesibilitas

- Gerak hanya respons aksi pengguna: dropdown/modal 150ms, toast muncul. Tanpa animasi saat halaman dimuat. `prefers-reduced-motion` dihormati di `app.css`.
- Fokus keyboard terlihat (ring `brand`). Semua tombol dan tautan bisa dijangkau Tab.
- Kontras teks minimal 4.5:1. Area sentuh minimal 40px di ponsel untuk bar aksi utama.
- Tabel memakai markup `<table>` yang benar, form memakai `<label>` terhubung ke input.

## 8. Cara Mengerjakan

1. Token, font, dan komponen dasar sebagai Blade component.
2. Halaman berurutan: shell, login, daftar surat, form, detail, antrean, dashboard, notifikasi, cetak, admin.
3. Setelah tiap halaman, screenshot 1280 dan 375 (Playwright/Chrome headless) dan periksa terhadap §2.
4. Data seed realistis (`SampleLetterSeeder`, hanya local): "Pensi Akhir Tahun", "Lomba Robotik Tingkat Kota", dan lain-lain pada berbagai status.
5. Tidak menambah dekorasi di luar spesifikasi. Bila ragu, pilih versi lebih sederhana.
