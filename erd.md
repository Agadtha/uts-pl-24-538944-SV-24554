# ERD: Mutasi Stok

Fitur ini menambah **satu tabel baru**, `mutasi_stok`, yang mencatat setiap
kejadian barang masuk atau barang keluar. Tabel `barang` dan `users` yang sudah
ada tidak diubah strukturnya.

## Diagram

```mermaid
erDiagram
    users ||--o{ mutasi_stok : "mencatat"
    barang ||--o{ mutasi_stok : "memiliki riwayat"

    users {
        bigint id PK
        string name
        string email UK
    }
    barang {
        bigint id PK
        string kode_barang UK
        string nama
        unsigned_int stok
    }
    mutasi_stok {
        bigint id PK
        bigint barang_id FK
        bigint user_id FK
        enum tipe
        unsigned_int jumlah
        unsigned_int stok_sesudah
        date tanggal
        unsigned_int urutan
        string catatan
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel `mutasi_stok`

| Kolom | Tipe | Null? | Aturan yang ditegakkan database |
|---|---|---|---|
| `id` | bigint unsigned, auto-increment | tidak | Primary key |
| `barang_id` | bigint unsigned | tidak | Foreign key ke `barang.id`, `ON DELETE RESTRICT` |
| `user_id` | bigint unsigned | tidak | Foreign key ke `users.id`, `ON DELETE RESTRICT` |
| `tipe` | enum(`masuk`, `keluar`) | tidak | Hanya dua nilai itu yang diterima |
| `jumlah` | unsigned integer | tidak | Tidak bisa negatif |
| `stok_sesudah` | unsigned integer | tidak | Tidak bisa negatif (stok tidak mungkin minus) |
| `tanggal` | date | tidak | Diisi server, bukan dari request |
| `urutan` | unsigned integer | tidak | Nomor urut per tipe per tanggal |
| `catatan` | string(255) | ya | Opsional |
| `created_at`, `updated_at` | timestamp | ya | Diisi Laravel |

### Kendala tambahan

| Kendala | Definisi |
|---|---|
| Unik | `UNIQUE (tipe, tanggal, urutan)` |
| Indeks | `INDEX (barang_id, created_at)` untuk membaca riwayat per barang |

## Relasi

| Relasi | Jenis | Keterangan |
|---|---|---|
| `barang` ke `mutasi_stok` | satu ke banyak | Satu barang punya banyak mutasi. Method `Barang::mutasi()`. |
| `users` ke `mutasi_stok` | satu ke banyak | Satu pengguna mencatat banyak mutasi. |

## Kode mutasi (tidak disimpan)

Kode seperti `OUT-20261205-001` **tidak disimpan sebagai kolom**. Kode dirakit
saat dibaca, lewat accessor `kode_mutasi` di model, dari tiga kolom:

```
kode_mutasi = (tipe == masuk ? "IN" : "OUT")
            + "-" + tanggal (format YYYYMMDD)
            + "-" + urutan (diisi nol di kiri, 3 digit)
```

Contoh: `tipe=keluar`, `tanggal=2026-12-05`, `urutan=1` menghasilkan
`OUT-20261205-001`.

## Alasan tiap keputusan

| Keputusan | Alasan |
|---|---|
| `UNIQUE (tipe, tanggal, urutan)` di database | Validasi di aplikasi tidak cukup: dua request bersamaan bisa sama-sama membaca urutan terakhir yang sama. Hanya database yang bisa menolak salah satunya secara pasti. |
| `ON DELETE RESTRICT` pada `barang_id` | Barang yang punya riwayat tidak boleh terhapus diam-diam, karena riwayatnya akan kehilangan acuan. |
| `ON DELETE RESTRICT` pada `user_id` | Jejak siapa yang mencatat mutasi harus tetap ada. |
| Kolom `tanggal` dan `urutan`, bukan kolom `kode_mutasi` | Kode adalah salinan dari tiga kolom itu. Menyimpannya berarti dua sumber kebenaran yang bisa tidak sinkron. |
| `stok_sesudah` disimpan | Riwayat bisa dibaca tanpa menjumlahkan ulang seluruh mutasi, dan mutasi lama tidak berubah walaupun stok diubah lewat jalur lain (misalnya `PUT /api/barang`). |
| `tanggal` diisi server | Klien tidak boleh menentukan tanggal mutasi. Zona waktu aplikasi `Asia/Jakarta` supaya mutasi pagi hari tidak tercatat tanggal kemarin. |
| Urutan per tipe per tanggal | Nomor `IN-` dan `OUT-` berjalan terpisah dan mulai dari 001 setiap hari. Antrean hanya terjadi pada request dengan tipe dan tanggal yang sama. |
| Tidak ada `DELETE` atau `UPDATE` untuk mutasi | Riwayat hanya bertambah. Mengubah riwayat termasuk out of scope. |
| Kendala `CHECK` tidak dipakai | Tes memakai SQLite, yang tidak bisa menambah `CHECK` lewat `ALTER TABLE`. Nilai negatif sudah dicegah tipe `unsigned` dan validasi `min:1` di aplikasi. |

## Migrasi

File: `backend/database/migrations/2026_12_05_000000_create_mutasi_stok_table.php`

```php
Schema::create('mutasi_stok', function (Blueprint $table) {
    $table->id();
    $table->foreignId('barang_id')->constrained('barang')->restrictOnDelete();
    $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
    $table->enum('tipe', ['masuk', 'keluar']);
    $table->unsignedInteger('jumlah');
    $table->unsignedInteger('stok_sesudah');
    $table->date('tanggal');
    $table->unsignedInteger('urutan');
    $table->string('catatan', 255)->nullable();
    $table->timestamps();

    $table->unique(['tipe', 'tanggal', 'urutan']);
    $table->index(['barang_id', 'created_at']);
});
```

Migrasi ini dibuat pada **Langkah 1** di `plan.md`, bukan pada commit dokumen.
