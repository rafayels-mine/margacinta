<?php

namespace App\Livewire;

use App\Livewire\Concerns\Beritahu;
use App\Models\BiayaOverhead;
use App\Models\PencatatanBiaya as Biaya;
use App\Services\PengeluaranService;
use App\Services\SuaraParser;
use App\Support\Format;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.app', ['subtitle' => 'Catat pengeluaran lewat ikon kategori, suara, atau ketikan singkat.'])]
#[Title('Pencatatan Biaya')]
class PencatatanBiaya extends Component
{
    use Beritahu, WithPagination;

    public string $id_overhead = '';

    public string $jumlah = '';

    public string $deskripsi = '';

    public string $tanggal = '';

    /** manual | ikon | suara */
    public string $sumber = 'ikon';

    public string $teks = '';

    /** Konfirmasi hasil suara sebelum disimpan (BR-08). */
    public bool $showKonfirmasi = false;

    public ?string $teksSuara = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Biaya::class);
        $this->tanggal = now()->toDateString();
    }

    public function pilihKategori(int $id): void
    {
        $this->id_overhead = (string) $id;
        $this->sumber = 'ikon';
        $this->resetErrorBag('id_overhead');
    }

    public function nominalCepat(int $n): void
    {
        $this->jumlah = (string) $n;
    }

    /** Mengurai teks (ketikan atau hasil suara) menjadi usulan; belum menyimpan apa pun. */
    public function urai(string $teks = ''): void
    {
        $this->authorize('create', Biaya::class);
        $teks = trim($teks !== '' ? $teks : $this->teks);

        if ($teks === '') {
            $this->addError('teks', 'Ketik atau ucapkan pengeluaran, mis. "Beli gas 20 ribu".');

            return;
        }

        $hasil = app(SuaraParser::class)->urai($teks, BiayaOverhead::all());

        $this->teks = $teks;
        $this->teksSuara = $teks;
        $this->sumber = 'suara';
        $this->jumlah = $hasil['nominal'] !== null ? Format::mentah($hasil['nominal']) : '';
        $this->id_overhead = $hasil['id_overhead'] ? (string) $hasil['id_overhead'] : '';
        $this->deskripsi = $teks;
        $this->resetErrorBag();
        $this->showKonfirmasi = true;
    }

    private function aturan(): array
    {
        return [
            'id_overhead' => ['required', 'exists:biaya_overhead,id_overhead'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'tanggal' => ['required', 'date'],
        ];
    }

    /** Simpan langsung (ikon/manual). */
    public function simpan(): void
    {
        $this->authorize('create', Biaya::class);
        $this->validate($this->aturan(), [], ['id_overhead' => 'Kategori biaya']);
        $this->catat($this->sumber === 'suara' ? 'manual' : $this->sumber);
    }

    /** Simpan hasil suara setelah pengguna memeriksa dan menyetujui (BR-08). */
    public function konfirmasiSuara(): void
    {
        $this->authorize('create', Biaya::class);
        $this->validate($this->aturan(), [], ['id_overhead' => 'Kategori biaya']);
        $this->catat('suara');
        $this->showKonfirmasi = false;
    }

    private function catat(string $sumber): void
    {
        $b = app(PengeluaranService::class)->catat(
            auth()->user(), (int) $this->id_overhead, (float) $this->jumlah, $sumber, $this->deskripsi ?: null, $this->tanggal,
        );

        $this->sukses('Tercatat: '.$b->biayaOverhead->nama.' '.Format::rupiah($b->jumlah).'.');
        $this->reset(['id_overhead', 'jumlah', 'deskripsi', 'teks', 'teksSuara']);
        $this->sumber = 'ikon';
        $this->tanggal = now()->toDateString();
    }

    public static function ikon(string $nama): string
    {
        $n = mb_strtolower($nama);

        return match (true) {
            str_contains($n, 'gas') || str_contains($n, 'bbm') || str_contains($n, 'bensin') => 'flame',
            str_contains($n, 'listrik') || str_contains($n, 'air') => 'zap',
            str_contains($n, 'kemas') || str_contains($n, 'plastik') || str_contains($n, 'kardus') => 'package',
            str_contains($n, 'transport') || str_contains($n, 'kirim') || str_contains($n, 'ongkos') => 'truck',
            str_contains($n, 'upah') || str_contains($n, 'gaji') || str_contains($n, 'tenaga') => 'users',
            default => 'wallet',
        };
    }

    public function render(): View
    {
        return view('livewire.pencatatan-biaya', [
            'kategori' => BiayaOverhead::orderBy('nama')->get(['id_overhead', 'nama']),
            'riwayat' => Biaya::with('biayaOverhead:id_overhead,nama')->latest('tanggal')->latest('id_pencatatan_biaya')->paginate(8),
        ]);
    }
}
