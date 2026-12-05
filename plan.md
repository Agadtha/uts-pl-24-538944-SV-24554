# Plan: Mutasi Stok

Fitur: mencatat barang masuk dan keluar dengan riwayat dan kode berbasis tanggal
(`IN-YYYYMMDD-NNN`, `OUT-YYYYMMDD-NNN`).

Dokumen acuan: `PRD.md` (acceptance criteria AC-1 sampai AC-8), `erd.md`
(bentuk data), `openapi.yaml` (kontrak).

## Aturan kerja

- Satu langkah sama dengan **satu commit**. Pesan commit diawali `Langkah N:`
  supaya `git log` bisa dicocokkan dengan dokumen ini.
- Setiap langkah punya cara cek **selesai** dan **gagal** yang bisa dijalankan
  tanpa membuka langkah lain.
- **Tes ditulis sebelum kodenya** (Langkah 2 sebelum Langkah 3).
- File tes **tidak boleh diubah** supaya hijau. Jika tesnya yang salah, perbaikan
  dilakukan di commit terpisah dengan alasan di pesan commit.
- Dokumen (`PRD.md`, `erd.md`, `openapi.yaml`, `plan.md`) di-commit lebih dulu,
  sebelum kode apa pun.

## Langkah 1: Migrasi, model, dan zona waktu

**Pekerjaan**
- Migrasi `create_mutasi_stok_table` sesuai `erd.md`.
- Model `MutasiStok` dengan accessor `kode_mutasi` (ditambahkan ke `$appends`).
- Relasi `Barang::mutasi()` dan `MutasiStok::barang()`, `MutasiStok::user()`.
- `APP_TIMEZONE` dibaca dari environment di `config/app.php`, dan diisi
  `Asia/Jakarta` di `docker-compose.yml`.
- Memasang ekstensi PHP `intl` di `backend/Dockerfile`, karena
  `php artisan db:table` membutuhkannya.
- Mengganti tes koneksi di `backend/docker-entrypoint.sh` dari `artisan db:show`
  ke PDO, supaya skrip tunggu tidak ikut gagal ketika `intl` belum ada.


**Selesai jika**
```bash
cd backend
php artisan migrate:fresh
php artisan tinker --execute="echo json_encode(Schema::getColumnListing('mutasi_stok'));"
```
- `migrate:fresh` berhasil tanpa error.
- Daftar kolom berisi: `id, barang_id, user_id, tipe, jumlah, stok_sesudah,
  tanggal, urutan, catatan, created_at, updated_at`.
- `docker compose up -d --build` menghasilkan `db` dan `backend` berstatus `(healthy)`.
- `docker compose exec backend php artisan db:table mutasi_stok` menampilkan
  semua kolom di `erd.md`, indeks unik `(tipe, tanggal, urutan)`, dan dua foreign key.
- Lewat tinker, menyisipkan dua baris dengan `(tipe, tanggal, urutan)` sama
  ditolak (`Duplicate entry`), dan `barang_id` yang tidak ada ditolak
  (`foreign key constraint fails`).

**Gagal jika:** migrasi error, kolom tidak lengkap, atau dua baris kembar
berhasil disisipkan.

**Commit:** `Langkah 1: migrasi, model, dan relasi mutasi_stok`

## Langkah 2: Tes untuk acceptance criteria (sengaja merah)

**Pekerjaan**
- `backend/tests/Feature/MutasiStokTest.php` untuk AC-1 sampai AC-8.
- Waktu dibekukan dengan `Carbon::setTestNow()` agar kode mutasi pasti.
- **Belum ada** rute atau controller. Tidak ada kode aplikasi pada commit ini.

**Selesai jika**
```bash
cd backend
php artisan test --filter=MutasiStokTest
```
- Tes **gagal**, dan alasannya adalah assertion yang tidak terpenuhi
  (misalnya `Expected 201 but received 404`).
- Tidak ada error sintaks atau kelas tidak ditemukan pada file tes.
- `git diff --stat HEAD~1` pada commit ini hanya menyentuh file di `tests/`.

**Gagal jika:** tes sudah hijau (berarti tes tidak menguji apa-apa), atau merah
karena salah ketik pada tes itu sendiri.

**Commit:** `Langkah 2: tes mutasi stok AC-1 sampai AC-8 (merah)`

## Langkah 3: Endpoint POST mutasi

**Pekerjaan**
- Rute `POST /api/barang/{barang}/mutasi` di bawah middleware `auth:sanctum`.
- `MutasiStokController@store` dengan validasi `tipe`, `jumlah`, `catatan`.
- Aturan keluar maksimal 50% stok saat ini (kecuali stok 10 atau kurang).
- Dalam satu transaksi: kunci baris barang, hitung `urutan`
  (`MAX(urutan) + 1` per tipe per tanggal), simpan mutasi, perbarui `barang.stok`.
- Jika `UNIQUE` bentrok, ulangi paling banyak 3 kali.
- Log `mutasi.dicatat` (info) dan `mutasi.ditolak` (warning) tanpa data pribadi.

**Selesai jika**
```bash
cd backend
php artisan test --filter=MutasiStokTest
```
- Seluruh tes AC-1 sampai AC-7 **hijau**.
- `git diff HEAD~1 -- tests/` **kosong** (file tes tidak berubah sejak Langkah 2).

**Gagal jika:** ada tes merah, atau file tes ikut berubah pada commit ini.

**Commit:** `Langkah 3: endpoint POST mutasi stok (tes hijau)`

## Langkah 4: Endpoint GET riwayat

**Pekerjaan**
- Rute `GET /api/barang/{barang}/mutasi`, terbaru lebih dulu, 10 data per halaman.
- Setiap item memuat `kode_mutasi`.
- Tes AC-8 sudah ada sejak Langkah 2 dan hanya perlu menjadi hijau.

**Selesai jika**
```bash
cd backend
php artisan test --filter=MutasiStokTest
```
- Tes AC-8 hijau: riwayat terurut terbaru, memuat `kode_mutasi`, dan barang
  yang tidak ada menghasilkan 404.
- Seluruh tes `MutasiStokTest` tetap hijau.

**Gagal jika:** urutan riwayat salah, `kode_mutasi` tidak muncul, atau ada tes
yang kembali merah.

**Commit:** `Langkah 4: endpoint GET riwayat mutasi stok`

## Langkah 5: Frontend dan verifikasi di docker compose

**Pekerjaan**
- Form mutasi (tipe, jumlah, catatan) dan daftar riwayat di
  `frontend/src/views/BarangView.vue`.
- Pesan error 422 dari server ditampilkan di UI.
- Setelah mutasi berhasil, stok di tabel barang ikut diperbarui.

**Selesai jika**
```bash
docker compose up -d --build
docker compose ps
```
- `db` dan `backend` berstatus `(healthy)`.
- Di `http://localhost:8080`: login, pilih barang, kirim mutasi keluar yang valid.
  Stok di tabel berkurang dan riwayat menampilkan kode `OUT-<tanggal hari ini>-001`.
- Kirim mutasi keluar yang melebihi 50% stok. Pesan error tampil dan stok tidak berubah.

**Gagal jika:** form tidak terkirim, stok tidak berubah di tabel, atau pesan
error tidak tampil.

**Commit:** `Langkah 5: form dan riwayat mutasi stok di frontend`

## Pemetaan langkah ke acceptance criteria

| Langkah | AC yang diverifikasi |
|---|---|
| 1 | (struktur data: unique dan foreign key) |
| 2 | AC-1 sampai AC-8 ditulis sebagai tes, semuanya merah |
| 3 | AC-1 sampai AC-7 hijau |
| 4 | AC-8 hijau |
| 5 | AC-1 dan AC-2 diperagakan dari UI |

## Urutan commit yang diharapkan di `git log`

```
Langkah 5: form dan riwayat mutasi stok di frontend
Langkah 4: endpoint GET riwayat mutasi stok
Langkah 3: endpoint POST mutasi stok (tes hijau)
Langkah 2: tes mutasi stok AC-1 sampai AC-8 (merah)
Langkah 1: migrasi, model, dan relasi mutasi_stok
docs: plan
docs: openapi
docs: ERD
docs: PRD
```
