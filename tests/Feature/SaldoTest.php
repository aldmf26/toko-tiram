<?php

namespace Tests\Feature;

use App\Http\Livewire\Saldo;
use App\Models\Pemilik;
use App\Models\Produk;
use App\Models\Satuan;
use App\Models\TransaksiStok;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SaldoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemakaian_sendiri_setelah_tanggal_mulai_tetap_mengurangi_saldo_tidak_dan_sebelumnya_tidak_dihitung(): void
    {
        $user = User::factory()->create();
        $pemilikAga = Pemilik::create(['pemilik' => 'aga']);
        $satuan = Satuan::create(['satuan' => 'pcs']);

        $produkSetelahMulai = $this->buatProduk($user, $satuan, $pemilikAga, 10000, 2);
        $produkSebelumMulai = $this->buatProduk($user, $satuan, $pemilikAga, 5000, 0);

        $this->buatPenjualan($user, $produkSetelahMulai, 3, 0, 'aga', '2026-12-18 10:00:00');
        $this->buatPenjualan($user, $produkSebelumMulai, 2, 0, 'aga', '2026-11-23 10:00:00');

        Livewire::test(Saldo::class)->assertSee('Rp. 50,000');
    }

    public function test_penjualan_ke_orang_lain_dengan_ttl_nol_tidak_ditambahkan_kembali(): void
    {
        $user = User::factory()->create();
        $pemilikAga = Pemilik::create(['pemilik' => 'aga']);
        $satuan = Satuan::create(['satuan' => 'pcs']);

        $produk = $this->buatProduk($user, $satuan, $pemilikAga, 10000, 2);

        $this->buatPenjualan($user, $produk, 3, 0, 'ts', '2026-12-18 10:00:00');

        Livewire::test(Saldo::class)->assertSee('Rp. 20,000');
    }

    private function buatProduk(User $user, Satuan $satuan, Pemilik $pemilik, int $harga, int $stok): Produk
    {
        return Produk::create([
            'nama_produk' => 'Produk Saldo ' . $harga . '-' . $stok,
            'deskripsi' => 'Test saldo',
            'harga' => $harga,
            'stok' => $stok,
            'foto' => null,
            'admin' => $user->name,
            'hrg_beli' => $harga,
            'tags' => null,
            'satuan_id' => $satuan->id,
            'rak_id' => 0,
            'pemilik_id' => $pemilik->id,
            'kd_produk' => random_int(100000, 999999),
        ]);
    }

    private function buatPenjualan(User $user, Produk $produk, int $jumlah, int $ttlRp, string $dijualKe, string $tanggal): void
    {
        TransaksiStok::create([
            'produk_id' => $produk->id,
            'jenis_transaksi' => 'penjualan',
            'jumlah' => $jumlah,
            'stok_sebelum' => $produk->stok + $jumlah,
            'stok_setelah' => $produk->stok,
            'urutan' => random_int(1, 999999),
            'no_invoice' => 'TEST-' . random_int(100000, 999999),
            'dijual_ke' => $dijualKe,
            'keterangan' => 'Test saldo',
            'tanggal' => $tanggal,
            'admin' => $user->name,
            'ttl_rp' => $ttlRp,
            'print_count' => 0,
        ]);
    }
}
