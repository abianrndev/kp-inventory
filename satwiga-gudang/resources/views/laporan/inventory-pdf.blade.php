<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Laporan Inventory</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; position: relative; min-height: 100%; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background-color: #f2f2f2; font-weight: bold; }
        .header { display: flex; align-items: center; margin-bottom: 20px; }
        .header .logo { width: 100px; height: 100px; background-color: #f2f2f2; border: 1px solid #ddd; display: flex; align-items: center; justify-content: center; margin-right: 20px; }
        .header .logo img { max-width: 100%; max-height: 100%; }
        .header .title { text-align: center; flex-grow: 1; }
        .info { margin-bottom: 20px; }
        .stok-rendah { color: red; }
        .stok-normal { color: green; }
        .footer { position: absolute; bottom: 10px; right: 10px; font-size: 10px; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <!-- Tempat untuk logo perusahaan -->
        {{-- <div class="logo">
            <img src="{{ asset('assets/sat.jpg') }}" alt="Logo Perusahaan">
        </div> --}}
        <div class="title">
            <h1 style="margin: 0;">PT. SATWIGA MUSTIKA NAGA</h1>
            <br>
            <h2 style="margin: 0;">LAPORAN INVENTORY BARANG</h2>
            <p>Tanggal Cetak: {{ date('d/m/Y H:i') }}</p>
        </div>
    </div>

    <div class="info">
        <p>Total Barang: {{ $barangs->count() }} item</p>
        <p>Total Stok: {{ $barangs->sum('stok') }} unit</p>
        <p>Barang Habis: {{ $barangs->where('stok', 0)->count() }} item</p>
        <p>Stok Rendah: {{ $barangs->where('stok', '<=', 5)->count() }} item</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Stok</th>
                <th>Satuan</th>
                <th>Status Stok</th>
            </tr>
        </thead>
        <tbody>
            @foreach($barangs as $index => $barang)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $barang->kode_barang }}</td>
                <td>{{ $barang->nama_barang }}</td>
                <td>{{ $barang->kategori->nama_kategori ?? 'Tanpa Kategori' }}</td>
                <td>{{ $barang->stok }}</td>
                <td>{{ $barang->satuan }}</td>
                <td class="{{ $barang->stok <= 5 ? 'stok-rendah' : 'stok-normal' }}">
                    {{ $barang->stok <= 5 ? 'Stok Rendah' : 'Normal' }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Footer untuk penanggung jawab -->
    <div class="footer">
        <p>Kepala Divisi Gudang</p>
        <br><br><br>
        <p>(SYAFRUDDIN)</p>
    </div>
</body>
</html>