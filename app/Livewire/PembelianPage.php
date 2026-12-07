<?php

namespace App\Livewire;

use App\Livewire\Concerns\Beritahu;
use App\Models\BahanBaku;
use App\Models\Pembelian;
use App\Services\PembelianService;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Catat pembelian bahan baku: menambah stok dan memperbarui harga beli.'])]
#[Title('Pembelian Bahan')]
class PembelianPage extends Component
{
    use Beritahu, WithPagination;

    public bool $showForm = false;

    public string $pemasok = '';

    public string $nomor_referensi = '';

    public string $tanggal = '';

    public string $catatan = '';

    /** @var list<array{id_bahan:string,kuantitas:string,harga_satuan:string}> */
    public array $baris = [];

    public bool $showDetail = false;

    public ?int $detailId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Pembelian::class);
    }

    public function tambah(): void
    {
        $this->authorize('create', Pembelian::class);
        $this->reset(['pemasok', 'nomor_referensi', 'catatan']);
        $this->tanggal = now()->toDateString();
        $this->baris = [['id_bahan' => '', 'kuantitas' => '', 'harga_satuan' => '']];
        $this->resetValidation();
        $this->showForm = true;
    }

    public function tambahBaris(): void
    {
        $this->baris[] = ['id_bahan' => '', 'kuantitas' => '', 'harga_satuan' => ''];
    }

    public function hapusBaris(int $i): void
    {
        unset($this->baris[$i]);
        $this->baris = array_values($this->baris);
    }

    /** Memilih bahan mengisi harga satuan dengan harga beli terakhir (boleh diubah). */
    public function updatedBaris($nilai, string $kunci): void
    {
        [$i, $field] = array_pad(explode('.', $kunci, 2), 2, null);

        if ($field === 'id_bahan' && $nilai !== '' && isset($this->baris[(int) $i]) && ($m = BahanBaku::find($nilai))) {
            $this->baris[(int) $i]['harga_satuan'] = Format::mentah($m->harga_beli);
        }
    }

    public function simpan(): void
    {
        $this->authorize('create', Pembelian::class);
        $this->validate([
            'pemasok' => ['nullable', 'string', 'max:255'],
            'nomor_referensi' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.id_bahan' => ['required', 'integer', 'exists:bahan_baku,id_bahan'],
            'baris.*.kuantitas' => ['required', 'numeric', 'gt:0'],
            'baris.*.harga_satuan' => ['required', 'numeric', 'min:0'],
        ], [], ['baris' => 'Daftar bahan', 'baris.*.id_bahan' => 'Bahan', 'baris.*.kuantitas' => 'Kuantitas', 'baris.*.harga_satuan' => 'Harga satuan']);

        $p = app(PembelianService::class)->catat(
            auth()->user(),
            array_map(fn ($b) => ['id_bahan' => (int) $b['id_bahan'], 'kuantitas' => $b['kuantitas'], 'harga_satuan' => $b['harga_satuan']], $this->baris),
            $this->pemasok ?: null, $this->nomor_referensi ?: null, $this->tanggal, $this->catatan ?: null,
        );

        $this->sukses('Pembelian '.Format::rupiah($p->total).' tersimpan. Stok dan harga bahan diperbarui.');
        $this->showForm = false;
    }

    public function lihat(int $id): void
    {
        $this->authorize('view', Pembelian::findOrFail($id));
        $this->detailId = $id;
        $this->showDetail = true;
    }

    public function render(): View
    {
        $total = collect($this->baris)->sum(fn ($b) => (is_numeric($b['kuantitas']) && is_numeric($b['harga_satuan'])) ? (float) $b['kuantitas'] * (float) $b['harga_satuan'] : 0);

        return view('livewire.pembelian-page', [
            'items' => Pembelian::with('user:id_user,name')->withCount('detail')->latest('tanggal')->latest('id_pembelian')->paginate(10),
            'bahan' => BahanBaku::orderBy('nama_bahan')->get(['id_bahan', 'nama_bahan', 'satuan', 'stok']),
            'totalForm' => $total,
            'detail' => $this->detailId ? Pembelian::with('detail.bahanBaku', 'user:id_user,name')->find($this->detailId) : null,
        ]);
    }
}
