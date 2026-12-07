<?php

namespace App\Livewire;

use App\Livewire\Concerns\Beritahu;
use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\Hpp;
use App\Models\Produk;
use App\Services\AIUsulanService;
use App\Services\HppService;
use App\Services\UsulanAlokasiService;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app', ['subtitle' => 'Hitung Harga Pokok Produksi dari bahan, tenaga kerja, dan overhead.'])]
#[Title('Kalkulator HPP')]
class KalkulatorHpp extends Component
{
    use Beritahu;

    public string $id_produk = '';

    public string $jumlah_hasil = '';

    public string $tanggal = '';

    public string $catatan = '';

    public bool $kurangi_stok = false;

    /** @var list<array{tipe:string,id:string,nilai:string,dasar:string}> */
    public array $alokasi = [];

    public ?string $catatanUsulan = null;

    /** @var array|null Hasil usulan AI alokasi biaya (AI-02). null kalau AI belum dipakai/gagal. */
    public ?array $usulanAI = null;

    public ?string $errorAI = null;

    public function mount(): void
    {
        $this->authorize('create', Hpp::class);
        $this->tanggal = now()->toDateString();
    }

    // ---- Baris alokasi ----

    public function tambahAlokasi(string $tipe): void
    {
        $this->alokasi[] = ['tipe' => $tipe === 'oh' ? 'oh' : 'tk', 'id' => '', 'nilai' => '', 'dasar' => ''];
    }

    public function hapusAlokasi(int $i): void
    {
        unset($this->alokasi[$i]);
        $this->alokasi = array_values($this->alokasi);
    }

    /** Saat sumber biaya dipilih, isi nilai dan dasar dari data master (boleh dikoreksi). */
    public function updatedAlokasi($nilai, string $kunci): void
    {
        [$i, $field] = array_pad(explode('.', $kunci, 2), 2, null);

        if ($field !== 'id' || ! isset($this->alokasi[(int) $i])) {
            return;
        }

        $baris = &$this->alokasi[(int) $i];
        $sumber = $nilai === '' ? null : ($baris['tipe'] === 'tk' ? BiayaTenagaKerja::find($nilai) : BiayaOverhead::find($nilai));
        $baris['nilai'] = $sumber ? Format::mentah($sumber->biaya) : '';
        $baris['dasar'] = (string) ($sumber?->dasar_pembagian ?? '');
    }

    /** Isi alokasi dengan usulan berbasis aturan (FR-13). Pengguna wajib memeriksanya. */
    public function usulkan(): void
    {
        $this->validate(['id_produk' => ['required', 'exists:produk,id_produk'], 'jumlah_hasil' => ['required', 'numeric', 'gt:0']]);

        $u = app(UsulanAlokasiService::class)->usulkan(Produk::findOrFail($this->id_produk), (float) $this->jumlah_hasil);

        $this->alokasi = array_map(fn ($b) => [
            'tipe' => $b['tipe'], 'id' => (string) $b['id'], 'nilai' => Format::mentah($b['nilai']), 'dasar' => $b['dasar'],
        ], $u['baris']);

        $this->catatanUsulan = $u['baris'] === []
            ? 'Belum ada data tenaga kerja atau overhead. Tambahkan di menu Master Data.'
            : 'Usulan sistem: periksa setiap nilai dan koreksi bila perlu. Keputusan akhir ada pada Anda.';
        $this->peringatan('Usulan alokasi terisi. Mohon diperiksa sebelum disimpan.');
    }

    /** Minta usulan alokasi biaya dari AI (AI-02). Hanya usulan, user tetap memutuskan. */
    public function usulkanAI(): void
    {
        $this->validate(['id_produk' => ['required', 'exists:produk,id_produk'], 'jumlah_hasil' => ['required', 'numeric', 'gt:0']]);

        $ai = app(AIUsulanService::class);

        if (! $ai->aktif()) {
            $this->errorAI = 'AI belum diaktifkan. Isi GEMINI_API_KEY di .env (dapatkan dari https://aistudio.google.com/apikey).';
            $this->usulanAI = null;

            return;
        }

        $biayaMaster = collect(BiayaTenagaKerja::orderBy('jenis')->get())
            ->map(fn ($b) => ['jenis' => 'tk', 'nama' => $b->jenis, 'biaya' => (float) $b->biaya])
            ->concat(collect(BiayaOverhead::orderBy('nama')->get())
                ->map(fn ($b) => ['jenis' => 'oh', 'nama' => $b->nama, 'biaya' => (float) $b->biaya]))
            ->values()->all();

        $usulan = $ai->usulanAlokasi(Produk::findOrFail($this->id_produk), (float) $this->jumlah_hasil, $biayaMaster);

        if ($usulan === null) {
            $this->errorAI = 'AI tidak dapat memberikan usulan saat ini. Coba lagi nanti atau gunakan usulan sistem.';
            $this->usulanAI = null;

            return;
        }

        $this->errorAI = null;
        $this->usulanAI = $usulan;
        $this->peringatan('Usulan alokasi dari AI telah muncul. Periksa setiap nilai sebelum disimpan.');
    }

    /** Terapkan usulan AI (baris yang valid) ke alokasi yang sedang diedit. User masih boleh mengedit. */
    public function terapkanAI(): void
    {
        if ($this->usulanAI === null || $this->usulanAI['baris'] === []) {
            return;
        }

        $baris = array_map(fn ($b) => [
            'tipe' => $b['tipe'],
            'id' => '', // AI tidak punya id master; user pilih manual atau biarkan kosong
            'nilai' => Format::mentah((string) $b['nilai']),
            'dasar' => $b['dasar'].' (usulan AI)',
        ], $this->usulanAI['baris']);

        $this->alokasi = $baris;
        $this->usulanAI = null;
        $this->sukses('Usulan AI diterapkan ke baris alokasi. Periksa dan koreksi bila perlu sebelum simpan.');
    }

    // ---- Perhitungan ----

    /** @return list<array<string,mixed>> */
    private function alokasiUntukServis(): array
    {
        return collect($this->alokasi)->filter(fn ($b) => $b['id'] !== '')->map(fn ($b) => [
            $b['tipe'] === 'tk' ? 'id_tenaga_kerja' : 'id_overhead' => (int) $b['id'],
            'nilai' => $b['nilai'] === '' ? null : $b['nilai'],
            'dasar' => $b['dasar'],
        ])->values()->all();
    }

    /** @return array{hasil: ?array<string,mixed>, pesan: ?string} */
    #[Computed]
    public function pratinjau(): array
    {
        if ($this->id_produk === '' || ! is_numeric($this->jumlah_hasil) || (float) $this->jumlah_hasil <= 0) {
            return ['hasil' => null, 'pesan' => null];
        }

        $produk = Produk::find($this->id_produk);
        if (! $produk) {
            return ['hasil' => null, 'pesan' => null];
        }

        try {
            return ['hasil' => app(HppService::class)->hitung($produk, (float) $this->jumlah_hasil, $this->alokasiUntukServis()), 'pesan' => null];
        } catch (ValidationException $e) {
            return ['hasil' => null, 'pesan' => collect($e->errors())->flatten()->first()];
        }
    }

    public function simpan(): void
    {
        $this->authorize('create', Hpp::class);
        $this->validate([
            'id_produk' => ['required', 'exists:produk,id_produk'],
            'jumlah_hasil' => ['required', 'numeric', 'gt:0'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $hpp = app(HppService::class)->simpan(
            auth()->user(), Produk::findOrFail($this->id_produk), (float) $this->jumlah_hasil,
            $this->alokasiUntukServis(), $this->tanggal, $this->catatan ?: null, $this->kurangi_stok,
        );

        $this->sukses('HPP tersimpan: '.Format::rupiah($hpp->hpp_per_unit).' per unit.');
        $this->reset(['alokasi', 'catatan', 'catatanUsulan', 'kurangi_stok']);
        unset($this->pratinjau);
    }

    public function render(): View
    {
        return view('livewire.kalkulator-hpp', [
            'produkList' => Produk::orderBy('nama_produk')->pluck('nama_produk', 'id_produk'),
            'tkList' => BiayaTenagaKerja::orderBy('jenis')->pluck('jenis', 'id_tenaga_kerja'),
            'ohList' => BiayaOverhead::orderBy('nama')->pluck('nama', 'id_overhead'),
            'riwayat' => Hpp::with('produk')->latest('tanggal')->latest('id_hpp')->limit(8)->get(),
        ]);
    }
}
