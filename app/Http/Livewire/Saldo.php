<?php

namespace App\Http\Livewire;

use App\Models\Produk;
use App\Models\Saldo as ModelsSaldo;
use App\Models\TransaksiStok;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Illuminate\Support\Facades\Http;


class Saldo extends Component
{
    public const TANGGAL_MULAI_HITUNG = '2026-11-24 00:00:00';

    public $saldo, $isLoading = false;

    public function mount()
    {
        $this->saldo = ModelsSaldo::latest()->value('saldo');
    }

    public function update()
    {
        $this->isLoading = true;
        ModelsSaldo::create([
            'saldo' => $this->saldo,
            'tgl' => date('Y-m-d'),
            'admin' => auth()->user()->name
        ]);
        $this->isLoading = false;
        $this->dispatch('close-modal', 'tambah');
    }
    public function render()
    {
        $ttlRpPenjualan = TransaksiStok::where('jenis_transaksi', 'penjualan')->sum('ttl_rp');
        $ttlHarga = Produk::sum(DB::raw('harga * stok'));
        $ttlHargaPemakaianSendiri = TransaksiStok::with('produk.pemilik')
            ->where('jenis_transaksi', 'penjualan')
            ->where('ttl_rp', 0)
            ->where('tanggal', '>=', self::TANGGAL_MULAI_HITUNG)
            ->get()
            ->filter(fn (TransaksiStok $transaksi): bool => $transaksi->produk && $transaksi->dijual_ke === $transaksi->produk->pemilik?->pemilik)
            ->sum(fn (TransaksiStok $transaksi): float => $transaksi->jumlah * $transaksi->produk->harga);

        $data = [
            'sisaSaldo' =>  ($this->saldo ?? 0) + $ttlHarga + $ttlHargaPemakaianSendiri
        ];
        return view('livewire.saldo', $data);
    }
}
