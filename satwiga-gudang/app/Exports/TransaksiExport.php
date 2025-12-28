<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class TransaksiExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    protected $transaksis;

    public function __construct($transaksis)
    {
        $this->transaksis = $transaksis;
    }

    public function collection()
    {
        return $this->transaksis;
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'Kode Barang',
            'Nama Barang',
            'Kategori',
            'Jenis Transaksi',
            'Jumlah',
            'Satuan',
            'User',
            'Keterangan',
        ];
    }

    public function map($transaksi): array
    {
        static $no = 0;
        $no++;

        return [
            $no,
            $transaksi->tanggal_transaksi,
            $transaksi->barang ? $transaksi->barang->kode_barang : '-',
            $transaksi->barang ? $transaksi->barang->nama_barang : '-',
            $transaksi->barang && $transaksi->barang->kategori ? $transaksi->barang->kategori->nama_kategori : '-',
            ucfirst($transaksi->jenis_transaksi),
            $transaksi->jumlah,
            $transaksi->barang ? $transaksi->barang->satuan : '-',
            $transaksi->user ? $transaksi->user->name : '-',
            $transaksi->keterangan ?: '-',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}