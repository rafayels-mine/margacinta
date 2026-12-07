<?php

namespace App\Tests\Feature;

use App\Livewire\BahanBakuPage;
use App\Livewire\OverheadPage;
use App\Livewire\TenagaKerjaPage;
use App\Models\BahanBaku;
use App\Models\BiayaOverhead;
use App\Models\BiayaTenagaKerja;
use App\Models\LogAktivitas;
use App\Tests\Concerns\MembuatData;
use App\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

class MasterPageTest extends TestCase
{
    use MembuatData, RefreshDatabase;

    public function test_akses_halaman_sesuai_peran(): void
    {
        $this->actingAs($this->pemilik())->get('/app/bahan-baku')->assertOk()->assertSee('Bahan Baku');
        $this->actingAs($this->produksi())->get('/app/bahan-baku')->assertOk();
        $this->actingAs($this->kasir())->get('/app/bahan-baku')->assertForbidden();
        $this->actingAs($this->produksi())->get('/app/tenaga-kerja')->assertForbidden();
        $this->actingAs($this->kasir())->get('/app/overhead')->assertForbidden();
        auth()->logout();
        $this->get('/app/bahan-baku')->assertRedirect('/login');
    }

    public function test_menu_menjadi_aktif_karena_rute_halaman_ada(): void
    {
        $html = $this->actingAs($this->pemilik())->get('/dashboard')->getContent();

        $this->assertStringContainsString(route('halaman.bahan-baku'), $html);
        $this->assertStringContainsString(route('halaman.tenaga-kerja'), $html);
    }

    public function test_tambah_ubah_hapus_bahan_baku(): void
    {
        $this->actingAs($this->pemilik());

        Livewire::test(BahanBakuPage::class)
            ->call('tambah')->assertSet('showForm', true)
            ->set('nama_bahan', 'Tepung Terigu')->set('satuan', 'kg')->set('harga_beli', '12500')
            ->call('simpan')->assertHasNoErrors()->assertSet('showForm', false)
            ->assertDispatched('toast', type: 'success', message: 'Bahan baku tersimpan.');

        $b = BahanBaku::firstWhere('nama_bahan', 'Tepung Terigu');
        $this->assertSame('12500.00', $b->harga_beli);

        Livewire::test(BahanBakuPage::class)
            ->call('ubah', $b->id_bahan)->assertSet('nama_bahan', 'Tepung Terigu')->assertSet('harga_beli', '12500')
            ->set('harga_beli', '14000')->call('simpan')->assertHasNoErrors();
        $this->assertSame('14000.00', $b->fresh()->harga_beli);
        $this->assertNotNull(LogAktivitas::where('model', 'BahanBaku')->where('aktivitas', 'ubah')->first(), 'perubahan tercatat (FR-14)');

        Livewire::test(BahanBakuPage::class)->call('hapus', $b->id_bahan);
        $this->assertDatabaseMissing('bahan_baku', ['id_bahan' => $b->id_bahan]);
    }

    public function test_validasi_bahan_baku_dengan_pesan_indonesia(): void
    {
        $this->actingAs($this->pemilik());

        Livewire::test(BahanBakuPage::class)->call('tambah')->call('simpan')
            ->assertHasErrors(['nama_bahan' => 'required', 'satuan' => 'required', 'harga_beli' => 'required'])
            ->assertSee('Nama bahan wajib diisi.');

        Livewire::test(BahanBakuPage::class)->call('tambah')
            ->set('nama_bahan', 'X')->set('satuan', 'kg')->set('harga_beli', '-5')->call('simpan')
            ->assertHasErrors(['harga_beli' => 'min']);
    }

    public function test_bahan_yang_dipakai_bom_tidak_bisa_dihapus(): void
    {
        ['tepung' => $t] = $this->produkDenganBom();
        $this->actingAs($this->pemilik());

        Livewire::test(BahanBakuPage::class)->call('hapus', $t->id_bahan)
            ->assertDispatched('toast', type: 'error', message: 'Bahan masih dipakai pada BOM atau pembelian, sehingga tidak dapat dihapus.');
        $this->assertDatabaseHas('bahan_baku', ['id_bahan' => $t->id_bahan]);
    }

    public function test_karyawan_produksi_hanya_melihat_tanpa_tombol_dan_tanpa_aksi_tulis(): void
    {
        $b = BahanBaku::create(['nama_bahan' => 'Gula', 'satuan' => 'kg', 'harga_beli' => 16000]);
        $this->actingAs($this->produksi());

        Livewire::test(BahanBakuPage::class)->assertSee('Gula')->assertDontSee('wire:click="tambah"', false)
            ->call('tambah')->assertForbidden();
        Livewire::test(BahanBakuPage::class)->call('hapus', $b->id_bahan)->assertForbidden();
        Livewire::test(BahanBakuPage::class)->call('ubah', $b->id_bahan)->assertForbidden();
        $this->assertDatabaseHas('bahan_baku', ['id_bahan' => $b->id_bahan]);
    }

    public function test_pencarian_dan_paginasi_bahan(): void
    {
        $this->actingAs($this->pemilik());
        foreach (range(1, 12) as $i) {
            BahanBaku::create(['nama_bahan' => sprintf('Bahan %02d', $i), 'satuan' => 'kg', 'harga_beli' => 1000]);
        }

        Livewire::test(BahanBakuPage::class)->assertSee('Bahan 01')->assertDontSee('Bahan 12')
            ->call('nextPage')->assertSee('Bahan 12')->assertDontSee('Bahan 01')
            ->set('cari', 'Bahan 07')->assertSee('Bahan 07')->assertDontSee('Bahan 12');
    }

    public function test_crud_tenaga_kerja_dan_dasar_pembagian(): void
    {
        $this->actingAs($this->pemilik());

        Livewire::test(TenagaKerjaPage::class)->call('tambah')
            ->set('jenis', 'Pembuat Kue')->set('biaya', '75000')->set('satuan_waktu', 'hari')->set('dasar_pembagian', 'jam kerja')
            ->call('simpan')->assertHasNoErrors();

        $tk = BiayaTenagaKerja::first();
        $this->assertSame('75000.00', $tk->biaya);

        Livewire::test(TenagaKerjaPage::class)->call('tambah')->set('jenis', 'X')->set('biaya', '1')->set('satuan_waktu', 'minggu')
            ->call('simpan')->assertHasErrors(['satuan_waktu' => 'in']);

        Livewire::test(TenagaKerjaPage::class)->call('hapus', $tk->id_tenaga_kerja);
        $this->assertSame(0, BiayaTenagaKerja::count());
    }

    public function test_crud_overhead_dan_proteksi_hapus_bila_dipakai(): void
    {
        $this->actingAs($this->pemilik());

        Livewire::test(OverheadPage::class)->call('tambah')->set('nama', 'Gas LPG')->set('biaya', '20000')->set('dasar_pembagian', 'unit')
            ->call('simpan')->assertHasNoErrors();
        $oh = BiayaOverhead::first();

        \App\Models\PencatatanBiaya::create(['id_user' => auth()->id(), 'id_overhead' => $oh->id_overhead, 'tanggal' => now(), 'jumlah' => 20000, 'sumber' => 'manual']);

        Livewire::test(OverheadPage::class)->call('hapus', $oh->id_overhead)->assertDispatched('toast', type: 'error', message: 'Sudah dipakai pada HPP atau pencatatan biaya, sehingga tidak dapat dihapus.');
        $this->assertSame(1, BiayaOverhead::count());
    }

    public function test_halaman_merender_komponen_modal_dan_pager(): void
    {
        $html = $this->actingAs($this->pemilik())->get('/app/bahan-baku')->getContent();

        $this->assertStringContainsString('wire:id=', $html);
        $this->assertStringContainsString('role="dialog"', $html);
        $this->assertStringContainsString('livewire', $html);
        $this->assertStringContainsString('entangle(&#039;showForm&#039;)', $html);
    }
}
