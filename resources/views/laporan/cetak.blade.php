@use('App\Support\Format')
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Penjualan DESAMARGA</title>
    <style>
        body { color: #17231a; font: 14px/1.45 Arial, sans-serif; margin: 24px auto; max-width: 1100px; padding: 0 20px; }
        h1, h2, p { margin: 0 0 10px; }
        h1 { font-size: 24px; }
        h2 { font-size: 16px; margin-top: 24px; }
        .muted { color: #526158; }
        .summary { display: grid; gap: 12px; grid-template-columns: repeat(5, 1fr); margin: 20px 0; }
        .summary div { border: 1px solid #cbd5ce; border-radius: 8px; padding: 12px; }
        .summary span { color: #526158; display: block; font-size: 12px; }
        .summary strong { display: block; font-size: 17px; margin-top: 5px; }
        .columns { display: grid; gap: 24px; grid-template-columns: 1fr 1fr; }
        table { border-collapse: collapse; margin-top: 8px; width: 100%; }
        th, td { border-bottom: 1px solid #dce3de; padding: 7px 8px; text-align: left; }
        th { background: #f1f5f2; }
        .number { text-align: right; white-space: nowrap; }
        .print-action { margin-bottom: 20px; }
        @media print {
            body { margin: 0; max-width: none; padding: 0; }
            .print-action { display: none; }
            .summary { gap: 6px; }
            .summary div { padding: 8px; }
            h2 { break-after: avoid; }
            tr { break-inside: avoid; }
        }
        @media (max-width: 700px) {
            .summary { grid-template-columns: repeat(2, 1fr); }
            .columns { grid-template-columns: 1fr; }
        }
    </style>
    <script>
        window.addEventListener('load', () => window.print());
    </script>
</head>
<body>
    <button class="print-action" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    <header>
        <h1>Laporan Penjualan DESAMARGA</h1>
        <p>Periode {{ Carbon\Carbon::parse($r['periode']['mulai'])->translatedFormat('d M Y') }} – {{ Carbon\Carbon::parse($r['periode']['sampai'])->translatedFormat('d M Y') }}</p>
        <p class="muted">
            Metode: {{ $r['metode'] ? (['tunai' => 'Tunai', 'transfer_bank' => 'Transfer', 'qris' => 'QRIS'][$r['metode']] ?? 'Semua metode') : 'Semua metode' }}
            · Dicetak {{ $generatedAt->translatedFormat('d M Y H:i') }}
        </p>
    </header>

    <section class="summary" aria-label="Ringkasan laporan">
        <div><span>Total penjualan</span><strong>{{ Format::rupiah($r['penjualan']) }}</strong></div>
        <div><span>Jumlah transaksi</span><strong>{{ $r['jumlah_transaksi'] }}</strong></div>
        <div><span>Rata-rata transaksi</span><strong>{{ Format::rupiah($r['rata_rata_transaksi']) }}</strong></div>
        <div><span>Total pengeluaran</span><strong>{{ Format::rupiah($r['total_pengeluaran']) }}</strong></div>
        <div><span>Laba kotor</span><strong>{{ Format::rupiah($r['laba_kotor']) }}</strong></div>
    </section>

    <div class="columns">
        <section>
            <h2>Rincian metode pembayaran</h2>
            <table>
                <thead><tr><th>Metode</th><th class="number">Transaksi</th><th class="number">Total</th></tr></thead>
                <tbody>
                    @foreach (['tunai' => 'Tunai', 'transfer_bank' => 'Transfer', 'qris' => 'QRIS'] as $metode => $label)
                        <tr><td>{{ $label }}</td><td class="number">{{ $r['rincian_metode'][$metode]['jumlah_transaksi'] }}</td><td class="number">{{ Format::rupiah($r['rincian_metode'][$metode]['total']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </section>
        <section>
            <h2>Produk terlaris</h2>
            <table>
                <thead><tr><th>Produk</th><th class="number">Qty</th><th class="number">Omzet</th></tr></thead>
                <tbody>
                    @forelse ($r['produk_terlaris'] as $produk)
                        <tr><td>{{ $produk['nama_produk'] }}</td><td class="number">{{ Format::angka($produk['kuantitas'], 2) }}</td><td class="number">{{ Format::rupiah($produk['omzet']) }}</td></tr>
                    @empty
                        <tr><td colspan="3">Belum ada produk terjual lunas pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>

    <section>
        <h2>Transaksi lunas</h2>
        <table>
            <thead><tr><th>Tanggal</th><th>No. nota</th><th>Metode</th><th class="number">Total</th></tr></thead>
            <tbody>
                @forelse ($transaksi as $t)
                    @php $metode = $t->pembayaran->first()?->metode ?? ''; @endphp
                    <tr>
                        <td>{{ $t->tanggal->format('d/m/Y H:i') }}</td>
                        <td>{{ $t->nomor_nota }}</td>
                        <td>{{ ['tunai' => 'Tunai', 'transfer_bank' => 'Transfer', 'qris' => 'QRIS'][$metode] ?? 'Lainnya' }}</td>
                        <td class="number">{{ Format::rupiah($t->total) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Tidak ada transaksi lunas pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</body>
</html>
