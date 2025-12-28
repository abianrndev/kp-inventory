<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class InventoryExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    protected $barangs;

    public function __construct($barangs)
    {
        $this->barangs = $barangs;
    }

    public function collection()
    {
        return $this->barangs;
    }

    public function headings(): array
    {
        return [
            'No',
            'Kode Barang',
            'Nama Barang',
            'Kategori',
            'Stok',
            'Satuan',
            'Deskripsi',
            'Status',
        ];
    }

    public function map($barang): array
    {
        static $no = 0;
        $no++;

        $status = 'Normal';
        if ($barang->stok == 0) {
            $status = 'Habis';
        } elseif ($barang->stok <= 5) {
            $status = 'Stok Rendah';
        }

        return [
            $no,
            $barang->kode_barang,
            $barang->nama_barang,
            $barang->kategori ? $barang->kategori->nama_kategori : '-',
            $barang->stok,
            $barang->satuan,
            $barang->deskripsi ?: '-',
            $status,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}