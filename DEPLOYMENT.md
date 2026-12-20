# Deployment Laravel ke Supabase + Vercel

Aplikasi ini menggunakan Laravel 12, PostgreSQL/Supabase, dan container Docker FrankenPHP/Caddy di Vercel.

> Jangan menaruh `DB_PASSWORD`, `APP_KEY`, atau service-role key Supabase ke Git, `NEXT_PUBLIC_*`, atau file yang akan dibagikan ke browser.

## 1. Siapkan Supabase

1. Buka Supabase project `hudlqcmevvkjkzoifcgp`.
2. Buka **Project Settings > Database**.
3. Catat:
   - Database host
   - Database port
   - Database name: `postgres`
   - Username: `postgres` atau `postgres.<project-ref>` untuk pooled connection
   - Database password
4. Untuk deployment production, gunakan **Session Pooler** atau **Transaction Pooler** Supabase jika host direct IPv4 tidak tersedia.

Contoh hostname langsung:

```text
db.hudlqcmevvkjkzoifcgp.supabase.co
```

Contoh port pooled dapat berupa `5432` atau `6543`, tergantung pilihan pooler yang tersedia pada dashboard Supabase.

## 2. Buat konfigurasi production lokal

Jangan commit `.env.production` atau password. Buat key Laravel:

```powershell
php artisan key:generate --show
```

Konfigurasi Laravel yang diperlukan:

```env
APP_NAME="SiAbon UD. Abon Ibu Karwati"
APP_ENV=production
APP_KEY=base64:ISI_HASIL_KEY_DI_ATAS
APP_DEBUG=false
APP_URL=https://nama-proyek.vercel.app

DB_CONNECTION=pgsql
DB_HOST=<host-supabase>
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres
DB_PASSWORD=<database-password-supabase>
DB_SSLMODE=require

SESSION_DRIVER=database
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=database
LOG_CHANNEL=stderr

FILESYSTEM_DISK=local
```

Jika memakai pooler Supabase, sesuaikan `DB_HOST`, `DB_PORT`, dan `DB_USERNAME` sesuai halaman Connect pada dashboard Supabase.

## 3. Jalankan migration ke Supabase

Di terminal lokal, gunakan sementara `.env` yang mengarah ke Supabase, lalu jalankan:

```powershell
php artisan config:clear
php artisan migrate --force
php artisan migrate:status
```

Migration ini baru harus dijalankan sekali sebagai release database. Jangan jalankan migration saat setiap container/container instance menyala.

Jika ingin menambahkan data awal:

```powershell
php artisan db:seed --force
```

Pastikan tabel `sessions`, `cache`, dan `cache_locks` sudah tersedia karena konfigurasi production memakai driver database.

## 4. Build dan test image Docker lokal

Pastikan Docker Desktop aktif.

```powershell
npm install
npm run build
docker build -t kpku-supabase-vercel .
```

Untuk menjalankan:

```powershell
docker run --rm -p 8080:80 `
  -e APP_KEY="base64:ISI_APP_KEY" `
  -e APP_ENV=production `
  -e APP_DEBUG=false `
  -e APP_URL="http://localhost:8080" `
  -e DB_CONNECTION=pgsql `
  -e DB_HOST="<host-supabase>" `
  -e DB_PORT=5432 `
  -e DB_DATABASE=postgres `
  -e DB_USERNAME=postgres `
  -e DB_PASSWORD="<database-password>" `
  -e DB_SSLMODE=require `
  -e SESSION_DRIVER=database `
  -e CACHE_STORE=database `
  -e QUEUE_CONNECTION=database `
  kpku-supabase-vercel
```

Buka `http://localhost:8080`.

## 5. Push konfigurasi deployment

Pastikan file berikut ada dan sudah dipush ke GitHub:

- `Dockerfile`
- `Caddyfile`
- `.dockerignore`
- `vercel.json`
- `composer.lock`
- `package-lock.json`

Commit `.env.example` Supabase hanya berisi placeholder, bukan credential asli.

## 6. Import project ke Vercel

1. Buka Vercel Dashboard.
2. Pilih **Add New > Project**.
3. Import repository `NengAnisa/KPKU`.
4. Pilih framework/preset **Container** jika Vercel tidak mendeteksi `Dockerfile` secara otomatis.
5. Jangan menaruh `.env` pada project Git.
6. Deploy sekali untuk memastikan build container berhasil.

## 7. Tambahkan Environment Variables Vercel

Di **Project Settings > Environment Variables**, tambahkan variabel ini untuk Production, Preview, dan Development sesuai kebutuhan:

| Variable | Nilai |
|---|---|
| `APP_NAME` | Nama aplikasi |
| `APP_ENV` | `production` |
| `APP_KEY` | Key Laravel yang stabil |
| `APP_DEBUG` | `false` |
| `APP_URL` | Domain Vercel production |
| `DB_CONNECTION` | `pgsql` |
| `DB_HOST` | Host Supabase/pooler |
| `DB_PORT` | `5432` atau `6543` |
| `DB_DATABASE` | `postgres` |
| `DB_USERNAME` | Username PostgreSQL |
| `DB_PASSWORD` | Database password Supabase |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `LOG_CHANNEL` | `stderr` |

Tambahkan semua variable sebagai **Secret** jika tersedia. Gunakan key database yang berbeda untuk Production dan Preview jika perlu isolasi data.

## 8. Deploy production

Menggunakan Git:

```text
Push ke branch main -> Vercel membuat deployment -> domain production diperbarui.
```

Menggunakan Vercel CLI:

```powershell
npm install -g vercel
vercel login
vercel link
vercel env pull .env.vercel
vercel deploy --prod
```

Jangan commit `.env.vercel`.

## 9. Verifikasi deployment

Setelah deployment selesai:

1. Buka `/up` untuk health-check Laravel.
2. Buka `/dashboard`; pengguna tanpa login harus diarahkan ke login.
3. Periksa **Vercel Logs** jika ada error `500`.
4. Pastikan data dan migration ada pada Supabase Table Editor.

## Catatan penting

- `NEXT_PUBLIC_SUPABASE_URL` dan `NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY` hanya diperlukan jika aplikasi Next.js/browser memakai Supabase SDK. Laravel saat ini cukup memakai `DB_*`.
- Jangan gunakan Supabase service-role key di aplikasi Laravel atau browser.
- File upload pada container Vercel tidak permanen. Gunakan Supabase Storage atau S3/Vercel Blob untuk file yang harus bertahan.
- Queue worker dan scheduler pada container tidak bisa dianggap selalu hidup. Gunakan Vercel Cron/Queue atau deploy worker terpisah.
- Vercel container cocok untuk HTTP; Vercel community PHP runtime lama dianggap deprecated dan Docker/container adalah jalur yang direkomendasikan untuk deployment baru.
