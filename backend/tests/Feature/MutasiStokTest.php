<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\MutasiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Tes acceptance criteria PRD.md (AC-1 sampai AC-8).
 * Waktu dibekukan supaya kode mutasi (IN/OUT-YYYYMMDD-NNN) bisa dipastikan.
 */
class MutasiStokTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-05 10:00:00');

        $this->user = User::factory()->create();
    }

    private function login(): void
    {
        Sanctum::actingAs($this->user);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function mutasi(Barang $barang, array $data)
    {
        return $this->postJson("/api/barang/{$barang->id}/mutasi", $data);
    }

    // AC-1: stok 100, keluar 51 -> 422; stok tetap; tidak ada mutasi baru
    public function test_keluar_melebihi_50_persen_stok_ditolak(): void
    {
        $this->login();
        $barang = Barang::factory()->create(['stok' => 100]);

        $this->mutasi($barang, ['tipe' => 'keluar', 'jumlah' => 51])
            ->assertStatus(422)
            ->assertJsonValidationErrors('jumlah');

        $this->assertSame(100, $barang->fresh()->stok);
        $this->assertSame(0, MutasiStok::count());
    }

    // AC-2: stok 100, keluar 50 -> 201; stok jadi 50; kode OUT-20261205-001; pelaku tercatat
    public function test_keluar_tepat_50_persen_stok_diterima(): void
    {
        $this->login();
        $barang = Barang::factory()->create(['stok' => 100]);

        $this->mutasi($barang, ['tipe' => 'keluar', 'jumlah' => 50])
            ->assertCreated()
            ->assertJsonPath('data.kode_mutasi', 'OUT-20261205-001')
            ->assertJsonPath('data.stok_sesudah', 50)
            ->assertJsonPath('data.user_id', $this->user->id);

        $this->assertSame(50, $barang->fresh()->stok);
        $this->assertDatabaseHas('mutasi_stok', [
            'barang_id' => $barang->id,
            'user_id' => $this->user->id,
            'tipe' => 'keluar',
            'jumlah' => 50,
            'stok_sesudah' => 50,
            'urutan' => 1,
        ]);
    }

    // AC-3: stok 8, keluar 8 -> 201; stok jadi 0 (pengecualian stok <= 10)
    public function test_stok_10_atau_kurang_boleh_dikeluarkan_seluruhnya(): void
    {
        $this->login();
        $barang = Barang::factory()->create(['stok' => 8]);

        $this->mutasi($barang, ['tipe' => 'keluar', 'jumlah' => 8])
            ->assertCreated()
            ->assertJsonPath('data.stok_sesudah', 0);

        $this->assertSame(0, $barang->fresh()->stok);
    }

    // AC-4: urutan IN dan OUT berjalan terpisah pada hari yang sama
    public function test_urutan_kode_terpisah_per_tipe_pada_hari_yang_sama(): void
    {
        $this->login();
        $barang = Barang::factory()->create(['stok' => 100]);

        $this->mutasi($barang, ['tipe' => 'keluar', 'jumlah' => 10])
            ->assertCreated()
            ->assertJsonPath('data.kode_mutasi', 'OUT-20261205-001');

        $this->mutasi($barang, ['tipe' => 'masuk', 'jumlah' => 5])
            ->assertCreated()
            ->assertJsonPath('data.kode_mutasi', 'IN-20261205-001');

        $this->mutasi($barang, ['tipe' => 'keluar', 'jumlah' => 10])
            ->assertCreated()
            ->assertJsonPath('data.kode_mutasi', 'OUT-20261205-002');
    }

    // AC-5: urutan kembali ke 001 pada hari berikutnya
    public function test_urutan_kembali_ke_001_pada_hari_berikutnya(): void
    {
        $this->login();
        $barang = Barang::factory()->create(['stok' => 100]);

        $this->mutasi($barang, ['tipe' => 'keluar', 'jumlah' => 10])
            ->assertCreated()
            ->assertJsonPath('data.kode_mutasi', 'OUT-20261205-001');

        Carbon::setTestNow('2026-12-06 10:00:00');

        $this->mutasi($barang, ['tipe' => 'keluar', 'jumlah' => 10])
            ->assertCreated()
            ->assertJsonPath('data.kode_mutasi', 'OUT-20261206-001');
    }

    // AC-6: stok masuk menambah stok
    public function test_barang_masuk_menambah_stok(): void
    {
        $this->login();
        $barang = Barang::factory()->create(['stok' => 10]);

        $this->mutasi($barang, ['tipe' => 'masuk', 'jumlah' => 20])
            ->assertCreated()
            ->assertJsonPath('data.kode_mutasi', 'IN-20261205-001')
            ->assertJsonPath('data.stok_sesudah', 30);

        $this->assertSame(30, $barang->fresh()->stok);
    }

    // AC-7a: tanpa token -> 401 (tidak memanggil login())
    public function test_tanpa_token_ditolak_401(): void
    {
        $barang = Barang::factory()->create(['stok' => 100]);

        $this->postJson("/api/barang/{$barang->id}/mutasi", ['tipe' => 'keluar', 'jumlah' => 1])
            ->assertUnauthorized();

        $this->getJson("/api/barang/{$barang->id}/mutasi")
            ->assertUnauthorized();
    }

    // AC-7b: barang tidak ada -> 404
    public function test_barang_tidak_ada_mengembalikan_404(): void
    {
        $this->login();
        $this->postJson('/api/barang/99999/mutasi', ['tipe' => 'keluar', 'jumlah' => 1])
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    // AC-7c: jumlah 0 atau negatif -> 422
    public function test_jumlah_nol_atau_negatif_ditolak(): void
    {
        $this->login();
        $barang = Barang::factory()->create(['stok' => 100]);

        $this->mutasi($barang, ['tipe' => 'masuk', 'jumlah' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('jumlah');

        $this->mutasi($barang, ['tipe' => 'masuk', 'jumlah' => -5])
            ->assertStatus(422)
            ->assertJsonValidationErrors('jumlah');

        $this->assertSame(0, MutasiStok::count());
    }

    // AC-8a: riwayat terbaru lebih dulu dan memuat kode_mutasi
    public function test_riwayat_terurut_terbaru_dan_memuat_kode(): void
    {
        $this->login();
        $barang = Barang::factory()->create(['stok' => 100]);

        $this->mutasi($barang, ['tipe' => 'masuk', 'jumlah' => 10])->assertCreated();

        Carbon::setTestNow('2026-12-05 10:05:00');
        $this->mutasi($barang, ['tipe' => 'keluar', 'jumlah' => 5])->assertCreated();

        $this->getJson("/api/barang/{$barang->id}/mutasi")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.kode_mutasi', 'OUT-20261205-001')
            ->assertJsonPath('data.1.kode_mutasi', 'IN-20261205-001');
    }

    // AC-8b: riwayat barang yang tidak ada -> 404
    public function test_riwayat_barang_tidak_ada_mengembalikan_404(): void
    {
        $this->login();
        $this->getJson('/api/barang/99999/mutasi')->assertNotFound();
    }
}
