@php
    // Format akuntansi: tanpa "Rp", nilai negatif dalam kurung.
    $uang = fn ($n) => ((float) $n < 0 ? '('.number_format(abs($n), 0, ',', '.').')' : number_format((float) $n, 0, ',', '.'));
    $mulai = Carbon\Carbon::parse($r['periode']['mulai'])->translatedFormat('d F Y');
    $sampai = Carbon\Carbon::parse($r['periode']['sampai'])->translatedFormat('d F Y');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Laporan Arus Kas maorrebos</title>
    <style>
        body { color: #17231a; font: 14px/1.45 Arial, sans-serif; margin: 32px auto; max-width: 820px; padding: 0 20px; }
        header { margin-bottom: 28px; text-align: center; }
        h1 { font-size: 38px; font-weight: 800; letter-spacing: -0.5px; margin: 0; }
        h1 span { color: #255b37; }
        .perusahaan { font-size: 18px; margin: 6px 0 2px; }
        .periode { font-size: 12px; margin: 0; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border-bottom: 1px solid #dce3de; padding: 8px 10px; text-align: left; }
        thead th { border-bottom: 2px solid #17231a; border-top: 1px solid #dce3de; font-size: 12px; text-transform: uppercase; }
        .number { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
        .saldo td { background: #f1f5f2; border-bottom: 2px solid #cbd5ce; font-weight: 700; text-transform: uppercase; }
        .bagian td { font-weight: 700; }
        .akun td:first-child { padding-left: 28px; }
        .kosong td { color: #526158; font-style: italic; padding-left: 28px; }
        .jumlah td { border-bottom: 2px solid #cbd5ce; font-weight: 700; }
        .catatan { color: #526158; font-size: 11px; margin-top: 16px; }
        .print-action { margin-bottom: 20px; }
        @media print {
            body { margin: 0; max-width: none; padding: 0; }
            .print-action { display: none; }
            .saldo td { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            tr { break-inside: avoid; }
        }
    </style>
    <script>
        window.addEventListener('load', () => window.print());
    </script>
</head>
<body>
    <button class="print-action" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    <header>
        <h1>Laporan <span>Arus Kas</span></h1>
        <p class="perusahaan">maorrebos</p>
        <p class="periode">Dari {{ $mulai }} sampai {{ $sampai }}</p>
    </header>

    <table>
        <thead><tr><th>Akun</th><th class="number">Total</th></tr></thead>
        <tbody>
            <tr class="saldo"><td>Saldo Awal Kas</td><td class="number">{{ $uang($r['saldo_awal']) }}</td></tr>

            <tr class="bagian"><td colspan="2">A. Arus Kas Dari Kegiatan Operasional</td></tr>
            @foreach ($r['operasional'] as $baris)
                <tr class="akun"><td>{{ $baris['akun'] }}</td><td class="number">{{ $uang($baris['jumlah']) }}</td></tr>
            @endforeach
            <tr class="jumlah"><td>Jumlah Kas Tersedia Dari Kegiatan Operasional</td><td class="number">{{ $uang($r['total_operasional']) }}</td></tr>

            <tr class="bagian"><td colspan="2">B. Arus Kas Dari Kegiatan Investasi</td></tr>
            @forelse ($r['investasi'] as $baris)
                <tr class="akun"><td>{{ $baris['akun'] }}</td><td class="number">{{ $uang($baris['jumlah']) }}</td></tr>
            @empty
                <tr class="kosong"><td colspan="2">Tidak ada transaksi</td></tr>
            @endforelse
            <tr class="jumlah"><td>Jumlah Kas Tersedia Dari Kegiatan Investasi</td><td class="number">{{ $uang($r['total_investasi']) }}</td></tr>

            <tr class="bagian"><td colspan="2">C. Arus Kas Dari Kegiatan Pendanaan</td></tr>
            @forelse ($r['pendanaan'] as $baris)
                <tr class="akun"><td>{{ $baris['akun'] }}</td><td class="number">{{ $uang($baris['jumlah']) }}</td></tr>
            @empty
                <tr class="kosong"><td colspan="2">Tidak ada transaksi</td></tr>
            @endforelse
            <tr class="jumlah"><td>Jumlah Kas Tersedia Dari Kegiatan Pendanaan</td><td class="number">{{ $uang($r['total_pendanaan']) }}</td></tr>

            <tr class="saldo"><td>Pergerakan Bersih Atas Kas (A+B+C)</td><td class="number">{{ $uang($r['pergerakan_bersih']) }}</td></tr>
            <tr class="saldo"><td>Saldo Akhir Kas</td><td class="number">{{ $uang($r['saldo_akhir']) }}</td></tr>
        </tbody>
    </table>

    <p class="catatan">Dalam rupiah. Saldo awal kas dihitung dari akumulasi penerimaan penjualan dikurangi pembelian bahan dan biaya yang tercatat sebelum periode. Dicetak {{ $generatedAt->translatedFormat('d M Y H:i') }}.</p>
</body>
</html>
