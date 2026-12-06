<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class MutasiStokController extends Controller
{
    // Stok sebesar ini atau kurang boleh dikeluarkan seluruhnya
    private const AMBANG_STOK_KECIL = 10;

    // Banyak percobaan ulang jika nomor urut bentrok dengan request lain
    private const MAKS_PERCOBAAN = 3;

    // POST /api/barang/{barang}/mutasi
    public function store(Request $request, Barang $barang): JsonResponse
    {
        $data = $request->validate([
            'tipe' => ['required', Rule::in(['masuk', 'keluar'])],
            'jumlah' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $mutasi = $this->catat($request, $barang, $data);

        Log::info('mutasi.dicatat', [
            'user_id' => $request->user()->id,
            'aksi' => 'mencatat barang ' . $data['tipe'],
            'barang_id' => $barang->id,
            'kode_mutasi' => $mutasi->kode_mutasi,
            'alasan' => 'permintaan lolos validasi dan aturan stok',
        ]);

        return response()->json([
            'message' => 'Mutasi stok berhasil dicatat.',
            'data' => $mutasi,
        ], 201);
    }

        // GET /api/barang/{barang}/mutasi
    public function index(Barang $barang): JsonResponse
    {
        // Terbaru lebih dulu. id dipakai sebagai pemutus seri jika created_at sama.
        $riwayat = $barang->mutasi()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        return response()->json($riwayat, 200);
    }

    private function catat(Request $request, Barang $barang, array $data): MutasiStok
    {
        for ($percobaan = 1; ; $percobaan++) {
            try {
                return DB::transaction(function () use ($request, $barang, $data) {
                    // Kunci baris barang: dua request untuk barang yang sama menunggu bergantian,
                    // sehingga masing-masing membaca stok yang terbaru.
                    $terkunci = Barang::whereKey($barang->id)->lockForUpdate()->firstOrFail();

                    if ($data['tipe'] === 'keluar') {
                        $this->pastikanBolehKeluar($request, $terkunci, $data['jumlah']);
                    }

                    $stokSesudah = $data['tipe'] === 'masuk'
                        ? $terkunci->stok + $data['jumlah']
                        : $terkunci->stok - $data['jumlah'];

                    $tanggal = now()->toDateString();

                    // Nomor urut per tipe per tanggal. Jika dua request bersamaan memilih angka yang
                    // sama, UNIQUE (tipe, tanggal, urutan) di database menolak salah satunya.
                    $urutan = (int) MutasiStok::where('tipe', $data['tipe'])
                        ->where('tanggal', $tanggal)
                        ->max('urutan') + 1;

                    $mutasi = MutasiStok::create([
                        'barang_id' => $terkunci->id,
                        'user_id' => $request->user()->id,
                        'tipe' => $data['tipe'],
                        'jumlah' => $data['jumlah'],
                        'stok_sesudah' => $stokSesudah,
                        'tanggal' => $tanggal,
                        'urutan' => $urutan,
                        'catatan' => $data['catatan'] ?? null,
                    ]);

                    $terkunci->update(['stok' => $stokSesudah]);

                    return $mutasi;
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($percobaan >= self::MAKS_PERCOBAAN) {
                    throw $e;
                }
                // Nomor urut bentrok: transaksi sudah dibatalkan, ulangi dengan nomor berikutnya
            }
        }
    }

    // Aturan bisnis: satu permintaan keluar maksimal 50% dari stok saat ini,
    // kecuali stok <= 10 (boleh dikeluarkan seluruhnya)
    private function pastikanBolehKeluar(Request $request, Barang $barang, int $jumlah): void
    {
        $batas = $barang->stok <= self::AMBANG_STOK_KECIL
            ? $barang->stok
            : intdiv($barang->stok, 2);

        if ($jumlah <= $batas) {
            return;
        }

        Log::warning('mutasi.ditolak', [
            'user_id' => $request->user()->id,
            'aksi' => 'mencatat barang keluar',
            'barang_id' => $barang->id,
            'alasan' => 'jumlah keluar melebihi batas 50% stok',
            'stok_saat_ini' => $barang->stok,
            'jumlah_diminta' => $jumlah,
            'batas' => $batas,
        ]);

        throw ValidationException::withMessages([
            'jumlah' => "Jumlah keluar melebihi 50% dari stok saat ini (maksimal {$batas}).",
        ]);
    }
}
