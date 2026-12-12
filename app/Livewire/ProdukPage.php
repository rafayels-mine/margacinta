<?php

namespace App\Livewire;

use App\Http\Requests\ProdukRequest;
use App\Livewire\Concerns\Beritahu;
use App\Models\BahanBaku;
use App\Models\Bom;
use App\Models\Produk;
use App\Services\BomService;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Kelola produk, gambar, dan komposisi bahan (BOM).'])]
#[Title('Produk dan BOM')]
class ProdukPage extends Component
{
    use Beritahu, WithFileUploads, WithPagination;

    public string $cari = '';

    /** Filter kategori: '' = semua produk, '-' = tanpa kategori. */
    #[Url(as: 'kategori', except: '')]
    public string $filterKategori = '';

    // --- Form produk ---
    public bool $showForm = false;

    public ?int $editId = null;

    public string $nama_produk = '';

    public string $kategori = '';

    public string $harga_jual = '';

    public string $stok = '0';

    public bool $is_active = true;

    public string $deskripsi = '';

    public ?string $gambar = null;

    public $foto = null;

    // --- Editor BOM ---
    public bool $showBom = false;

    public ?int $bomProdukId = null;

    public ?int $bomId = null;

    public string $versi = '';

    public bool $bomAktif = true;

    public string $bomCatatan = '';

    /** @var list<array{id_bahan:string,jumlah:string}> */
    public array $baris = [];

    public function mount(): void
    {
        $this->authorize('viewAny', Produk::class);
    }

    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function pilihKategori(string $kategori): void
    {
        $this->filterKategori = $kategori;
        $this->resetPage();
    }

    // ================= Produk =================

    public function tambah(): void
    {
        $this->authorize('create', Produk::class);
        $this->reset(['editId', 'nama_produk', 'kategori', 'harga_jual', 'stok', 'is_active', 'deskripsi', 'gambar', 'foto']);
        $this->resetValidation();
        $this->showForm = true;
    }

    public function ubah(int $id): void
    {
        $p = Produk::findOrFail($id);
        $this->authorize('update', $p);

        $this->resetValidation();
        $this->editId = $id;
        $this->nama_produk = $p->nama_produk;
        $this->kategori = (string) $p->kategori;
        $this->harga_jual = Format::mentah($p->harga_jual);
        $this->stok = Format::mentah($p->stok);
        $this->is_active = $p->is_active;
        $this->deskripsi = (string) $p->deskripsi;
        $this->gambar = $p->gambar;
        $this->foto = null;
        $this->showForm = true;
    }

    public function simpan(): void
    {
        $data = $this->validate((new ProdukRequest)->rules() + ['foto' => ['nullable', 'image', 'max:2048']]);
        unset($data['foto']);

        $data['harga_jual'] = $data['harga_jual'] === '' ? null : $data['harga_jual'];
        $data['kategori'] = trim((string) $data['kategori']) ?: null;
        $data['gambar'] = $this->gambar;
        if ($this->foto) {
            $data['gambar'] = $this->foto->store('produk', 'public');
        }

        if ($this->editId) {
            $p = Produk::findOrFail($this->editId);
            $this->authorize('update', $p);
            $lama = $p->gambar;
            $p->update($data);
            if ($this->foto && $lama && ! str_starts_with($lama, 'http')) {
                Storage::disk('public')->delete($lama);
            }
            $this->sukses('Produk diperbarui.');
        } else {
            $this->authorize('create', Produk::class);
            Produk::create($data);
            $this->sukses('Produk tersimpan.');
        }

        $this->foto = null;
        $this->showForm = false;
    }

    public function hapus(int $id): void
    {
        $p = Produk::findOrFail($id);
        $this->authorize('delete', $p);

        if ($p->hpp()->exists() || $p->detailPenjualan()->exists() || $p->rekomendasiHarga()->exists()) {
            $this->galat('Produk sudah memiliki HPP atau transaksi, sehingga tidak dapat dihapus.');

            return;
        }

        $p->delete();
        $this->sukses('Produk dihapus.');
    }

    // ================= BOM =================

    public function bukaBom(int $idProduk): void
    {
        $p = Produk::findOrFail($idProduk);
        $this->authorize('view', $p);
        $this->authorize('viewAny', Bom::class);

        $bom = $p->bom()->aktif()->latest('id_bom')->with('bomDetail')->first();

        $this->resetValidation();
        $this->bomProdukId = $idProduk;
        $this->bomId = $bom?->id_bom;
        $this->versi = $bom?->versi ?? '';
        $this->bomAktif = $bom?->is_active ?? true;
        $this->bomCatatan = (string) $bom?->catatan;
        $this->baris = $bom
            ? $bom->bomDetail->map(fn ($d) => ['id_bahan' => (string) $d->id_bahan, 'jumlah' => Format::mentah($d->jumlah)])->all()
            : [['id_bahan' => '', 'jumlah' => '']];
        $this->showBom = true;
    }

    public function tambahBaris(): void
    {
        $this->baris[] = ['id_bahan' => '', 'jumlah' => ''];
    }

    public function hapusBaris(int $i): void
    {
        unset($this->baris[$i]);
        $this->baris = array_values($this->baris);
    }

    /** Simpan sebagai BOM yang sama (ubah) atau versi baru bila $versiBaru. */
    public function simpanBom(bool $versiBaru = false): void
    {
        $produk = Produk::findOrFail($this->bomProdukId);
        $bom = ($this->bomId && ! $versiBaru) ? Bom::findOrFail($this->bomId) : null;
        $this->authorize($bom ? 'update' : 'create', $bom ?? Bom::class);

        $this->validate([
            'versi' => ['nullable', 'string', 'max:50'],
            'bomCatatan' => ['nullable', 'string', 'max:1000'],
            'baris' => ['required', 'array', 'min:1'],
            'baris.*.id_bahan' => ['required', 'integer', 'distinct', 'exists:bahan_baku,id_bahan'],
            'baris.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
        ], [], ['baris' => 'Komposisi bahan', 'baris.*.id_bahan' => 'Bahan', 'baris.*.jumlah' => 'Jumlah']);

        app(BomService::class)->simpan($produk, [
            'versi' => $versiBaru ? null : $this->versi,
            'is_active' => $this->bomAktif,
            'catatan' => $this->bomCatatan,
            'detail' => array_map(fn ($b) => ['id_bahan' => (int) $b['id_bahan'], 'jumlah' => $b['jumlah']], $this->baris),
        ], $bom);

        $this->sukses($versiBaru ? 'Versi BOM baru tersimpan.' : 'BOM tersimpan.');
        $this->showBom = false;
    }

    public function render(): View
    {
        $bahan = $this->showBom ? BahanBaku::orderBy('nama_bahan')->get(['id_bahan', 'nama_bahan', 'satuan', 'harga_beli']) : collect();

        $estimasi = 0.0;
        foreach ($this->baris as $b) {
            $m = $bahan->firstWhere('id_bahan', (int) ($b['id_bahan'] ?: 0));
            $estimasi += $m ? (float) ($b['jumlah'] ?: 0) * (float) $m->harga_beli : 0;
        }

        return view('livewire.produk-page', [
            'items' => Produk::cari($this->cari ?: null)
                ->when($this->filterKategori === '-', fn ($q) => $q->whereNull('kategori'))
                ->when(! in_array($this->filterKategori, ['', '-'], true), fn ($q) => $q->where('kategori', $this->filterKategori))
                ->withCount('bom')
                ->with(['bom' => fn ($q) => $q->aktif()->withCount('bomDetail')])->orderBy('nama_produk')->paginate(12),
            'bahan' => $bahan,
            'estimasi' => $estimasi,
            'jumlahPerKategori' => Produk::cari($this->cari ?: null)
                ->selectRaw('kategori, COUNT(*) as jumlah')->groupBy('kategori')->orderBy('kategori')
                ->pluck('jumlah', 'kategori'),
            'daftarKategori' => $this->showForm ? Produk::whereNotNull('kategori')->distinct()->orderBy('kategori')->pluck('kategori') : collect(),
        ]);
    }
}
