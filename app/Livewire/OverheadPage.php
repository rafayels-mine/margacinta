<?php

namespace App\Livewire;

use App\Http\Requests\BiayaOverheadRequest;
use App\Livewire\Concerns\Beritahu;
use App\Models\BiayaOverhead;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Biaya tidak langsung seperti gas, listrik, dan kemasan.'])]
#[Title('Overhead')]
class OverheadPage extends Component
{
    use Beritahu, WithPagination;

    public bool $showForm = false;

    public ?int $editId = null;

    public string $nama = '';

    public string $biaya = '';

    public string $dasar_pembagian = '';

    public string $catatan = '';

    public function mount(): void
    {
        $this->authorize('viewAny', BiayaOverhead::class);
    }

    public function tambah(): void
    {
        $this->authorize('create', BiayaOverhead::class);
        $this->reset(['editId', 'nama', 'biaya', 'dasar_pembagian', 'catatan']);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function ubah(int $id): void
    {
        $m = BiayaOverhead::findOrFail($id);
        $this->authorize('update', $m);

        $this->resetValidation();
        $this->editId = $id;
        $this->nama = $m->nama;
        $this->biaya = Format::mentah($m->biaya);
        $this->dasar_pembagian = (string) $m->dasar_pembagian;
        $this->catatan = (string) $m->catatan;
        $this->showForm = true;
    }

    public function simpan(): void
    {
        $this->authorize('create', BiayaOverhead::class);
        $data = $this->validate((new BiayaOverheadRequest)->rules());

        if ($this->editId) {
            $m = BiayaOverhead::findOrFail($this->editId);
            $this->authorize('update', $m);
            $m->update($data);
            $this->sukses('Biaya overhead diperbarui.');
        } else {
            BiayaOverhead::create($data);
            $this->sukses('Biaya overhead tersimpan.');
        }

        $this->showForm = false;
    }

    public function hapus(int $id): void
    {
        $m = BiayaOverhead::findOrFail($id);
        $this->authorize('delete', $m);

        if ($m->alokasiBiaya()->exists() || $m->pencatatanBiaya()->exists()) {
            $this->galat('Sudah dipakai pada HPP atau pencatatan biaya, sehingga tidak dapat dihapus.');

            return;
        }

        $m->delete();
        $this->sukses('Biaya overhead dihapus.');
    }

    public function render(): View
    {
        return view('livewire.overhead-page', ['items' => BiayaOverhead::orderBy('nama')->paginate(10)]);
    }
}
