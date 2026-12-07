<?php

namespace App\Livewire;

use App\Http\Requests\BahanBakuRequest;
use App\Livewire\Concerns\Beritahu;
use App\Models\BahanBaku;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Kelola bahan baku, harga beli, dan stok.'])]
#[Title('Bahan Baku')]
class BahanBakuPage extends Component
{
    use Beritahu, WithPagination;

    public string $cari = '';

    public bool $showForm = false;

    public ?int $editId = null;

    public string $nama_bahan = '';

    public string $satuan = '';

    public string $harga_beli = '';

    public string $catatan = '';

    public function mount(): void
    {
        $this->authorize('viewAny', BahanBaku::class);
    }

    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function tambah(): void
    {
        $this->authorize('create', BahanBaku::class);
        $this->reset(['editId', 'nama_bahan', 'satuan', 'harga_beli', 'catatan']);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function ubah(int $id): void
    {
        $bahan = BahanBaku::findOrFail($id);
        $this->authorize('update', $bahan);

        $this->resetValidation();
        $this->editId = $id;
        $this->nama_bahan = $bahan->nama_bahan;
        $this->satuan = $bahan->satuan;
        $this->harga_beli = Format::mentah($bahan->harga_beli);
        $this->catatan = (string) $bahan->catatan;
        $this->showForm = true;
    }

    public function simpan(): void
    {
        $data = $this->validate((new BahanBakuRequest)->rules());

        if ($this->editId) {
            $bahan = BahanBaku::findOrFail($this->editId);
            $this->authorize('update', $bahan);
            $bahan->update($data);
            $this->sukses('Bahan baku diperbarui.');
        } else {
            $this->authorize('create', BahanBaku::class);
            BahanBaku::create($data);
            $this->sukses('Bahan baku tersimpan.');
        }

        $this->showForm = false;
    }

    public function hapus(int $id): void
    {
        $bahan = BahanBaku::findOrFail($id);
        $this->authorize('delete', $bahan);

        if ($bahan->bomDetail()->exists() || $bahan->detailPembelian()->exists()) {
            $this->galat('Bahan masih dipakai pada BOM atau pembelian, sehingga tidak dapat dihapus.');

            return;
        }

        $bahan->delete();
        $this->sukses('Bahan baku dihapus.');
    }

    public function render(): View
    {
        return view('livewire.bahan-baku-page', [
            'items' => BahanBaku::cari($this->cari ?: null)->orderBy('nama_bahan')->paginate(10),
        ]);
    }
}
