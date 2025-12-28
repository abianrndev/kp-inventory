<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; position: relative; min-height: 100%; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .header { display: flex; align-items: center; margin-bottom: 20px; }
        .header .logo { width: 100px; height: 100px; background-color: #f2f2f2; border: 1px solid #ddd; display: flex; align-items: center; justify-content: center; margin-right: 20px; }
        .header .logo img { max-width: 100%; max-height: 100%; }
        .header .title { text-align: center; flex-grow: 1; font-size: 12px; }
        .info { margin-bottom: 20px; }
        .masuk { color: green; }
        .keluar { color: red; }
        .footer { position: absolute; bottom: 10px; right: 10px; font-size: 14px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        {{-- <!-- Tempat untuk logo perusahaan -->
        <div class="logo">
            <!-- Tambahkan logo perusahaan di sini -->
            <!-- <img src="{{ asset('assets/sat.jpg') }}" alt="Logo Perusahaan"> -->
        </div> --}}
        <div class="title">
            <h1 style="margin: 0;">PT. SATWIGA MUSTIKA NAGA</h1>
            <br>
            <h2 style="margin: 0;">LAPORAN TRANSAKSI BARANG</h2>
            <p>Tanggal Cetak: {{ date('d/m/Y H:i') }}</p>
        </div>
    </div>

    <div class="info">
        <p>Total Transaksi: {{ $transaksis->count() }} transaksi</p>
        <p>Barang Masuk: {{ $transaksis->where('jenis_transaksi', 'masuk')->sum('jumlah') }} unit</p>
        <p>Barang Keluar: {{ $transaksis->where('jenis_transaksi', 'keluar')->sum('jumlah') }} unit</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Jenis</th>
                <th>Jumlah</th>
                <th>User</th>
                <th>Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($transaksis as $index => $transaksi)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $transaksi->tanggal_transaksi->format('d/m/Y') }}</td>
                <td>{{ $transaksi->barang->kode_barang }}</td>
                <td>{{ $transaksi->barang->nama_barang }}</td>
                <td class="{{ $transaksi->jenis_transaksi }}">
                    {{ ucfirst($transaksi->jenis_transaksi) }}
                </td>
                <td>{{ $transaksi->jumlah }} {{ $transaksi->barang->satuan }}</td>
                <td>{{ $transaksi->user->name }}</td>
                <td>{{ $transaksi->keterangan }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        <p>Kepala Divisi Gudang</p>
        <br><br><br>
        <p>(SYAFRUDDIN)</p>
    </div>
</body>
</html>