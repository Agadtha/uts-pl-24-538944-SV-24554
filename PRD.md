# PRD: Mutasi Stok

## Masalah
Stok barang hanya bisa diubah lewat PUT /api/barang tanpa jejak: tidak
diketahui siapa yang mengubah, kapan, dan berapa. Selisih stok tidak bisa dilacak.

## Penggunanya siapa
Petugas gudang (sudah login) yang mencatat barang masuk dan keluar,
dan admin yang memeriksa riwayatnya.

## Out of scope
- Mengubah atau menghapus mutasi yang sudah tercatat
- Mutasi banyak barang sekaligus
- Membatasi PUT /api/barang yang masih bisa mengubah stok langsung
- Laporan atau ekspor riwayat

## Acceptance criteria
(waktu server dibekukan pada 2026-12-05)
- AC-1: Stok 100, keluar 51 -> 422; stok tetap 100; tidak ada baris mutasi baru.
- AC-2: Stok 100, keluar 50 -> 201; stok jadi 50; kode OUT-20261205-001;
        user_id pelaku tercatat.
- AC-3: Stok 8, keluar 8 -> 201; stok jadi 0 (pengecualian stok <= 10).
- AC-4: Pada hari yang sama: keluar, masuk, keluar -> kode OUT-20261205-001,
        IN-20261205-001, OUT-20261205-002 (urutan terpisah per tipe).
- AC-5: Hari berikutnya (2026-12-06), mutasi keluar pertama -> OUT-20261206-001.
- AC-6: Stok masuk 20 pada stok 10 -> 201; stok jadi 30.
- AC-7: Tanpa token -> 401. Barang tidak ada -> 404. Jumlah 0 atau negatif -> 422.