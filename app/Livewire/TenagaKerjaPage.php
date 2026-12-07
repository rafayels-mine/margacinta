<?php

namespace App\Livewire;

use App\Http\Requests\BiayaTenagaKerjaRequest;
use App\Livewire\Concerns\Beritahu;
use App\Models\BiayaTenagaKerja;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Biaya tenaga kerja yang ikut membentuk HPP.'])]
#[Title('Tenaga Kerja')]
class TenagaKerjaPage extends Component
{
    use Beritahu, WithPagination;

    public bool $showForm = false;

    public ?int $editId = null;

    public string $jenis = '';

    public string $biaya = '';

    public string $satuan_waktu = 'hari';

    public string $dasar_pembagian = '';

    public string $catatan = '';

    public function mount(): void
    {
        $this->authorize('viewAny', BiayaTenagaKerja::class);
    }

    public function tambah(): void
    {
        $this->authorize('create', BiayaTenagaKerja::class);
        $this->reset(['editId', 'jenis', 'biaya', 'dasar_pembagian', 'catatan']);
        $this->satuan_waktu = 'hari';
        $this->resetValidation();
        $this->showForm = true;
    }

    public function ubah(int $id): void
    {
        $m = BiayaTenagaKerja::findOrFail($id);
        $this->authorize('update', $m);

        $this->resetValidation();
        $this->editId = $id;
        $this->jenis = $m->jenis;
        $this->biaya = Format::mentah($m->biaya);
        $this->satuan_waktu = $m->satuan_waktu;
        $this->dasar_pembagian = (string) $m->dasar_pembagian;
        $this->catatan = (string) $m->catatan;
        $this->showForm = true;
    }

    public function simpan(): void
    {
        $this->authorize('create', BiayaTenagaKerja::class);
        $data = $this->validate((new BiayaTenagaKerjaRequest)->rules());

        if ($this->editId) {
            $m = BiayaTenagaKerja::findOrFail($this->editId);
            $this->authorize('update', $m);
            $m->update($data);
            $this->sukses('Biaya tenaga kerja diperbarui.');
        } else {
            BiayaTenagaKerja::create($data);
            $this->sukses('Biaya tenaga kerja tersimpan.');
        }

        $this->showForm = false;
    }

    public function hapus(int $id): void
    {
        $m = BiayaTenagaKerja::findOrFail($id);
        $this->authorize('delete', $m);

        if ($m->alokasiBiaya()->exists()) {
            $this->galat('Sudah dipakai pada perhitungan HPP, sehingga tidak dapat dihapus.');

            return;
        }

        $m->delete();
        $this->sukses('Biaya tenaga kerja dihapus.');
    }

    public function render(): View
    {
        return view('livewire.tenaga-kerja-page', ['items' => BiayaTenagaKerja::orderBy('jenis')->paginate(10)]);
    }
}
