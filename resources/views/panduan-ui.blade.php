@use('App\Support\Format')
<x-layouts.app title="Panduan UI" subtitle="Katalog komponen design system. Hanya tampil saat APP_DEBUG aktif.">

    <div class="space-y-8">
        <x-card title="Tombol">
            <div class="flex flex-wrap gap-3">
                <x-button icon="plus">Utama</x-button>
                <x-button variant="secondary">Outline</x-button>
                <x-button variant="neutral">Netral</x-button>
                <x-button variant="accent" icon="cart">Aksen</x-button>
                <x-button variant="danger" icon="trash">Hapus</x-button>
                <x-button variant="ghost">Ghost</x-button>
                <x-button size="sm" variant="secondary">Kecil</x-button>
                <x-button size="lg" icon="check">Besar (kasir)</x-button>
                <x-button disabled>Nonaktif</x-button>
            </div>
        </x-card>

        <x-card title="Form dan input">
            <form class="grid gap-4 sm:grid-cols-2" onsubmit="return false">
                <x-input name="nama" label="Nama bahan" placeholder="Contoh: Tepung Terigu" hint="Nama yang mudah dikenali." required />
                <x-select name="satuan" label="Satuan" placeholder="Pilih satuan" :options="['kg' => 'Kilogram', 'liter' => 'Liter', 'pack' => 'Pack']" required />
                <x-input-rupiah name="harga" label="Harga beli" hint="Ketik angka saja." value="12500" required />
                <x-input name="cari" label="Pencarian" icon="search" placeholder="Cari produk..." />
                <div class="sm:col-span-2"><x-textarea name="catatan" label="Catatan" /></div>
            </form>
        </x-card>

        <x-card title="Lencana dan peringatan">
            <div class="mb-4 flex flex-wrap gap-2">
                <x-badge tone="success">Lunas</x-badge><x-badge tone="warning">Belum lunas</x-badge>
                <x-badge tone="danger">Rugi</x-badge><x-badge tone="info">Menunggu</x-badge><x-badge>Netral</x-badge>
            </div>
            <div class="grid gap-3 md:grid-cols-2">
                <x-alert type="success" title="Tersimpan">Transaksi berhasil dicatat.</x-alert>
                <x-alert type="info" title="Informasi">Harga bahan terbaru akan dipakai pada HPP berikutnya.</x-alert>
                <x-alert type="warning" title="Perhatian">Margin 5% di bawah batas minimum 10%.</x-alert>
                <x-alert type="danger" title="Bahaya">Harga jual di bawah HPP; setiap penjualan akan merugi.</x-alert>
            </div>
        </x-card>

        <x-card title="Statistik">
            <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                <x-stat-card label="Total Penjualan" value="Rp 12.500.000" icon="bag" :trend="12" :spark="[3,4,3,6,5,8,7,9,12]" />
                <x-stat-card label="Total Pengeluaran" value="Rp 4.250.000" icon="wallet" tone="orange" :trend="8" :invert="true" :spark="[5,4,6,5,7,6,6,8,7]" />
                <x-stat-card label="Laba Kotor" value="Rp 8.250.000" icon="calculator" :trend="-4.5" :spark="[8,7,9,6,7,5,6,5,6]" />
                <x-stat-card label="Total Transaksi" value="156 Transaksi" icon="chart" tone="violet" :trend="10" :spark="[2,3,2,4,5,4,6,7,8]" />
            </div>
        </x-card>

        <x-card title="Grafik garis (SVG, tanpa library)" x-data="{ r: 'a' }">
            <div class="seg mb-4" role="tablist" aria-label="Contoh periode">
                <button type="button" role="tab" class="seg-btn" x-bind:class="r === 'a' && 'seg-btn-active'" x-on:click="r = 'a'">7 Hari</button>
                <button type="button" role="tab" class="seg-btn" x-bind:class="r === 'b' && 'seg-btn-active'" x-on:click="r = 'b'">Ada nilai negatif</button>
            </div>
            <div x-show="r === 'a'"><x-line-chart id="demo-a" ringkasan="Contoh grafik tujuh hari" :labels="['Sen','Sel','Rab','Kam','Jum','Sab','Min']" :series="[
                ['nama' => 'Pendapatan', 'warna' => '#2f7144', 'nilai' => [6000000, 8200000, 9100000, 8000000, 12500000, 13200000, 10800000]],
                ['nama' => 'Pengeluaran', 'warna' => '#f59e0b', 'nilai' => [2100000, 3400000, 4200000, 3600000, 6200000, 6500000, 4900000]],
                ['nama' => 'Laba', 'warna' => '#a855f7', 'nilai' => [3900000, 4800000, 4900000, 4400000, 6300000, 6700000, 5900000]],
            ]" /></div>
            <div x-show="r === 'b'" x-cloak><x-line-chart id="demo-b" ringkasan="Contoh grafik dengan laba negatif" :labels="['1','2','3','4','5']" :series="[
                ['nama' => 'Laba', 'warna' => '#a855f7', 'nilai' => [250000, -120000, -300000, 80000, 410000]],
            ]" /></div>
        </x-card>

        <x-card title="Pencarian, tab, dan kartu produk (pola Kasir Visual)">
            <x-search placeholder="Cari produk..." class="mx-auto mb-5 max-w-2xl" />
            <div class="mb-6 flex flex-wrap justify-center gap-3">
                <x-button variant="secondary" icon="search">Pilih Kategori</x-button>
                <x-button variant="secondary" icon="pin">Pilih Lokasi</x-button>
            </div>
            <x-tabs :tabs="['kue' => 'Kue Basah', 'kering' => 'Kue Kering', 'minuman' => 'Minuman']">
                <x-tab-panel name="kue">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <x-product-card name="Kue Kelapa Khas Pangandaran" :price="Format::rupiah(15000)" badge="Terlaris" />
                        <x-product-card name="Dodol Nanas" :price="Format::rupiah(22000)" />
                        <x-product-card name="Kue Lapis Legit" :price="Format::rupiah(45000)" badge="Baru" badge-tone="success" />
                        <x-product-card name="Produk tanpa harga" />
                    </div>
                </x-tab-panel>
                <x-tab-panel name="kering"><x-empty-state title="Belum ada kue kering" text="Tab ini contoh isi yang berbeda." /></x-tab-panel>
                <x-tab-panel name="minuman"><x-empty-state title="Belum ada minuman" /></x-tab-panel>
            </x-tabs>
        </x-card>

        <x-card title="Tabel" :padding="false">
            <x-slot:actions><x-button size="sm" icon="plus">Tambah</x-button></x-slot:actions>
            <div class="p-4 sm:p-6">
                <x-table :headers="['Nama', 'Satuan', '>Harga', 'Status', '>Aksi']" aria-label="Contoh bahan baku">
                    @foreach ($contoh as $b)
                        <tr>
                            <td class="font-medium text-slate-900">{{ $b['nama'] }}</td>
                            <td>{{ $b['satuan'] }}</td>
                            <td class="num">{{ Format::rupiah($b['harga']) }}</td>
                            <td><x-badge :tone="['Tersedia' => 'success', 'Menipis' => 'warning', 'Habis' => 'danger'][$b['status']]">{{ $b['status'] }}</x-badge></td>
                            <td class="num">
                                <div class="flex justify-end gap-1">
                                    <x-button variant="ghost" size="sm" class="btn-icon" aria-label="Ubah {{ $b['nama'] }}"><x-icon name="pencil" /></x-button>
                                    <form method="POST" action="#" data-confirm="Data {{ $b['nama'] }} akan dihapus permanen." data-confirm-title="Hapus bahan?" data-confirm-text="Ya, hapus" onsubmit="return false">
                                        <x-button type="submit" variant="ghost" size="sm" class="btn-icon text-red-600 hover:bg-red-50" aria-label="Hapus {{ $b['nama'] }}"><x-icon name="trash" /></x-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
                <div class="mt-6">
                    <p class="mb-2 text-sm font-semibold text-slate-600">Keadaan kosong</p>
                    <x-table :headers="['Nama', '>Harga']" :empty="true" empty-title="Belum ada bahan baku" empty-text="Tambahkan bahan pertama Anda untuk mulai menghitung HPP." />
                </div>
            </div>
        </x-card>

        <x-card title="Modal, konfirmasi, dan notifikasi">
            <div class="flex flex-wrap gap-3">
                <x-button x-on:click="$dispatch('open-modal', 'contoh')" icon="plus">Buka modal</x-button>
                <x-button variant="secondary" x-on:click="Alpine.store('dialog').confirm({ title: 'Simpan input suara?', message: 'Periksa kembali: Beli gas Rp 20.000.', confirmText: 'Ya, simpan', tone: 'primary' }).then(ok => ok && $store.toast.success('Biaya tersimpan.'))">Dialog konfirmasi</x-button>
                <x-button variant="secondary" x-on:click="$store.toast.success('Transaksi tersimpan.')">Toast sukses</x-button>
                <x-button variant="secondary" x-on:click="$store.toast.error('Gagal menyimpan. Coba lagi.')">Toast galat</x-button>
                <x-button variant="secondary" x-on:click="$store.toast.warning('Harga di bawah HPP.')">Toast peringatan</x-button>
                <x-button variant="secondary" x-on:click="$store.toast.info('Data diperbarui.')">Toast info</x-button>
            </div>
        </x-card>

        <x-modal name="contoh" title="Tambah bahan baku">
            <div class="space-y-4">
                <x-input name="modal_nama" label="Nama bahan" required />
                <x-input-rupiah name="modal_harga" label="Harga beli" />
            </div>
            <x-slot:footer>
                <x-button variant="secondary" x-on:click="$dispatch('close-modal', 'contoh')">Batal</x-button>
                <x-button x-on:click="$dispatch('close-modal', 'contoh'); $store.toast.success('Bahan tersimpan.')">Simpan</x-button>
            </x-slot:footer>
        </x-modal>
    </div>
</x-layouts.app>
