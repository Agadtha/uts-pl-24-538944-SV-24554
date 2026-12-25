# Audit Keamanan Repo UTS: Inventori Gudang
NIM/Nama: [ISI] · Branch: feature/mutasi-stok · Commit: [ISI] · Tanggal: [ISI]

**Cara periksa:** membaca kode dan konfigurasi, Gitleaks 8.24.2, Trivy 0.70.0 (CRITICAL/HIGH), `npm audit`, `php artisan test`.

## Temuan dan perbaikan
| # | Temuan dan risikonya | Perbaikan |
|---|---|---|
| 1 | Password admin tertulis di seeder, README, dan Postman; siapa pun yang membaca repo bisa login. | Diambil dari `SEED_ADMIN_PASSWORD`; seeder default mati; password baru mencabut token lama. |
| 2 | Login tanpa batas percobaan (brute force). | `throttle:5,1`; Nginx menimpa `X-Forwarded-For`. |
| 3 | Token Sanctum tidak kedaluwarsa. | Berlaku 8 jam. |
| 4 | Port backend 8000 terbuka, melewati Nginx. | Ditutup; hanya `127.0.0.1:8080`. Database tanpa port. |
| 5 | Nginx berjalan sebagai root; image hanya dikunci tag. | `nginx-unprivileged`, `USER 101`; backend `www-data` dengan `COPY --chown`; image dikunci digest [PASTIKAN semua FROM]. |
| 6 | Image frontend: 9 HIGH (CVE-2026-124747, -140044, -38754, BusyBox). | `apk upgrade`; scan ulang: [ISI]. |
| 7 | Laravel 13.37.0: CVE-2026-142610 dan -142612 (HIGH, DoS). | Diperbarui ke [ISI versi]; scan ulang: [ISI]. |
| 8 | Dependensi frontend rentan (axios, follow-redirects, vite, esbuild). | Diperbarui; `npm audit`: [ISI]. |
| 9 | `.dockerignore` dan `.gitignore` belum menutup file uji, `.env.*`, dan kunci. | Ditambahkan. |

## Rahasia dan bukti
- Gitleaks pada riwayat git semua branch: no leaks found.
- Password lama dianggap bocor; diganti 25 Desember 2026; login lama ditolak: ya (HTTP 401).
- `whoami`: backend www-data, frontend nginx.
- `php artisan test`: 29 lulus.
- Trivy CRITICAL/HIGH setelah perbaikan: repo 0, backend 0, frontend 0.

## Sengaja dibiarkan
| Hal | Alasan dan risiko tersisa |
|---|---|
| `php artisan serve` | Cukup untuk demo lokal; bukan server produksi. |
| HTTP tanpa TLS | Hanya localhost; wajib TLS bila di-deploy. |
| Token di localStorage | Pindah ke cookie mengubah alur login; berisiko bila ada XSS. |
| Semua user boleh mengubah data | Hanya ada akun admin; perlu peran bila user bertambah. |
| Action di `ci.yml` masih memakai tag | SHA belum diverifikasi; prioritas berikutnya karena job deploy bisa menulis package. |
| `apk upgrade` saat build | Build tidak sepenuhnya reproducible; diterima demi patch. |
| Riwayat git tidak ditulis ulang | Nilai lama sudah diganti sehingga tidak berlaku. |
| PHP 8.3.19 dari base FrankenPHP 1.4 | Versi lama, tidak diperiksa Trivy. Ditingkatkan sebagai prioritas berikutnya. |

## Batasan
Workflow Trivy belum pernah berjalan karena runner org mati; hasil scan berasal dari laptop. Scan bersih tidak membuktikan aplikasi bebas celah.
