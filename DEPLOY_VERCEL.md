# Deploy SIPS ke Vercel

Production: <https://sips-smkn1-surabaya.vercel.app>
Repo GitHub: <https://github.com/chikka-creator/SIPS>
Project Vercel: `sips-smkn1-surabaya` (team `chikka-creators-projects`)

## Arsitektur deploy

| Komponen | Pilihan |
|---|---|
| Runtime | Community runtime `vercel-php` (fungsi `api/index.php` meneruskan ke `public/index.php`) |
| Database | Neon Postgres (marketplace Vercel, plan free) — koneksi pooled saat runtime |
| Session/cache | Database (tabel hasil migrasi), queue `sync`, log ke `stderr` |
| Aset frontend | Vite build ke `public/build`, disajikan sebagai static |
| Storage runtime | `/tmp/storage` (filesystem serverless hanya bisa tulis di `/tmp`; diatur di `bootstrap/app.php` bila env `VERCEL` ada) |
| Cache konfigurasi Laravel | `/tmp/*.php` lewat env `APP_*_CACHE` di `vercel.json` |

## Environment variables (Production)

Diatur lewat `vercel env add` (nilai rahasia tersimpan sebagai Secret):

- `APP_KEY` — kunci aplikasi (dibuat dari `php artisan key:generate --show`)
- `APP_ENV=production`, `APP_DEBUG=false`
- `APP_URL=https://sips-smkn1-surabaya.vercel.app`
- `DB_CONNECTION=pgsql`, `DB_URL=<DATABASE_URL pooled dari Neon>`, `DB_SSLMODE=require`
- `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — cadangan diskrit dari env Neon
- `DB_NEON_ENDPOINT=<label pertama host pooled, termasuk akhiran -pooler>` — **wajib**: libpq di runtime Vercel tidak mengirim SNI, tanpa parameter endpoint ini Neon menolak koneksi pooled (`Endpoint ID is not specified`). Diimplementasikan di `App\Database\Connectors\PostgresConnector` (menambahkan `;options=endpoint=...` ke DSN). Jangan menaruh `options=...` di query `DB_URL`: config `options` Laravel harus array PDO options.
- `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`, `LOG_CHANNEL=stderr`, `FILESYSTEM_DISK=local`, `MAIL_MAILER=log`

Sebagian nilai non-rahasia juga tertulis di `vercel.json` (`env`), yang berlaku saat fungsi berjalan.

## Migrasi & seed database

Migrasi DDL pada Neon **jangan** lewat pooled endpoint (tidak stabil untuk transaksi DDL); gunakan URL unpooled (`DATABASE_URL_UNPOOLED` dari env Neon) dan port 5432:

```powershell
# ambil env dari Vercel ke file lokal (jangan commit)
vercel env pull .env.local

# di PowerShell lain, parse DATABASE_URL_UNPOOLED ke $env:DB_URL, lalu:
$env:DB_CONNECTION = 'pgsql'; $env:DB_PORT = '5432'; $env:APP_ENV = 'production'
php -d extension=pdo_pgsql artisan migrate --force
php -d extension=pdo_pgsql artisan db:seed --force   # hanya pertama kali; SEED_DEMO_PASSWORD bila ingin selain default
```

Seed production membuat akun demo + data master (organisasi, jenis surat, settings). `SampleLetterSeeder` otomatis dilewati karena guard environment `local`.

## Deploy ulang

```powershell
vercel deploy --prod --yes
```

`installCommand` hanya `npm ci`: image build Vercel tidak memiliki binary `composer` (exit 127 bila dicoba), dan builder `vercel-php` menginstal dependensi Composer sendiri. `buildCommand` menjalankan `npm run build`. Migrasi **tidak** dijalankan saat build — jalankan langkah migrasi unpooled di atas bila ada migration baru.

## Keterbatasan yang diketahui (serverless)

- **Upload tidak persisten**: file surat, lampiran, kop, dan tanda tangan yang diunggah tersimpan di `/tmp` dan hilang saat container dingin/didaur ulang. Placeholder kop sengaja disalin ulang dari `resources/placeholders/` saat runtime. Untuk produksi sungguhan, pindahkan disk `local`/`public` ke object storage (mis. Vercel Blob / S3) — belum dikerjakan.
- Tidak ada queue worker/scheduler persisten; queue memakai driver `sync`.
- Deploy CLI saat ini tidak terhubung otomatis ke GitHub. Hubungkan repo di dashboard Vercel (project → Settings → Git) bila ingin deploy otomatis setiap push, atau tetap deploy manual dengan `vercel deploy --prod`.

## Verifikasi cepat

```powershell
curl.exe -I https://sips-smkn1-surabaya.vercel.app/login
vercel logs --deployment https://sips-smkn1-surabaya.vercel.app --since 10m
```
