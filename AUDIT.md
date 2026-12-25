# Audit Keamanan Repo UTS: Inventori Gudang
Commit dasar: 0bff1de (arsip ZIP). Tanggal: 24 Desember 2026.

## Temuan dan perbaikan
| # | Temuan (cara penyerang memakainya) | Perbaikan |
|---|---|---|
| 1 | **Kritis:** password admin tertulis di seeder, README, Postman, dan seeder aktif secara default. Siapa pun yang membaca repo bisa login. | Password dari `SEED_ADMIN_PASSWORD`; `RUN_SEEDER=false`; nilai baru merotasi password dan mencabut token. |
| 2 | Login tanpa batas percobaan (brute force). | `throttle:5,1`; Nginx menimpa `X-Forwarded-For` agar IP tidak bisa dipalsukan. |
| 3 | Token Sanctum berlaku selamanya; token curian tetap berguna. | Kedaluwarsa 8 jam. |
| 4 | API di port 8000 terbuka ke jaringan, melewati Nginx. | Port dihapus. Hanya `127.0.0.1:8080` (UI dan `/api`). DB tanpa port. |
| 5 | Nginx berjalan sebagai root; base image lama. | `nginx-unprivileged:1.30.9-alpine`, Node 22, PHP 8.3 Alpine 3.23, multi-stage. |
| 6 | Dependensi frontend rentan menurut `npm audit` (axios, follow-redirects, vite, esbuild). | Diperbarui; `npm audit` kini 0. |
| 7 | `.dockerignore` belum menutup file uji; `.gitignore` belum menutup `.env.*` dan kunci. | Ditambahkan. |

## Rahasia
- Gitleaks 8.24.2 pada isi arsip: tidak ada temuan. Ia **tidak** menandai password pada temuan 1, yang ditemukan lewat pembacaan manual.
- Riwayat git: **[BELUM DIPERIKSA, isi hasil `gitleaks git`]**.
- Password lama harus dianggap bocor. Rotasi: **[tanggal, dan bukti login lama ditolak (401)]**.

## Bukti
- `php artisan test`: 18 lulus. `npm run build`: berhasil.
- Trivy 0.70.0 misconfig + secret (CRITICAL/HIGH): 0 misconfig pada kedua Dockerfile.
- `whoami`: backend **[isi]**, frontend **[isi]** (harapan: www-data, nginx).
- Trivy vuln repo dan image: **[isi jumlah CRITICAL/HIGH dari laptop]**.

## Sengaja dibiarkan
| Hal | Alasan dan risiko tersisa |
|---|---|
| `php artisan serve` | Cukup untuk demo lokal; bukan server produksi. |
| HTTP tanpa TLS | Hanya localhost; wajib TLS bila di-deploy. |
| Token di localStorage | Pindah ke cookie HttpOnly mengubah alur autentikasi. Risiko bila ada XSS; tidak ditemukan `v-html`. |
| Semua user boleh CRUD | Aplikasi hanya punya akun admin; perlu peran bila user bertambah. |
| Action di `ci.yml` masih memakai tag | Belum diverifikasi SHA-nya. Job deploy punya `packages: write`, jadi ini prioritas berikutnya. |
| Backend memakai satu user DB aplikasi dengan akses penuh ke skemanya | Dibutuhkan untuk migrasi saat start. |
| `package.json` backend tanpa lockfile | Tidak dipakai di image; tidak ikut diaudit npm. |
| Riwayat git tidak ditulis ulang | Rotasi sudah mematikan nilai lama. |

## Batasan
Docker tidak tersedia saat perbaikan disusun dan database kerentanan Trivy tidak bisa diunduh, jadi image belum di-build. Dependensi PHP belum diaudit CVE. Workflow Trivy belum pernah berjalan (runner org mati).
