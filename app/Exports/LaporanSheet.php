<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanSheet implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    private string $judul;

    private array $kepala;

    private array $baris;

    public function __construct(string $judul, array $kepala, array $baris)
    {
        $this->judul = $judul;
        $this->kepala = $kepala;
        $this->baris = $baris;
    }

    public function array(): array
    {
        $hasil = [];
        foreach ($this->baris as $row) {
            $hasil[] = array_map(function ($sel) {
                return $this->amankan($sel);
            }, $row);
        }

        return $hasil;
    }

    public function headings(): array
    {
        return $this->kepala;
    }

    public function title(): string
    {
        return $this->judul;
    }

    public function styles(Worksheet $sheet)
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    // Cegah teks yang diawali = + - @ dibaca Excel sebagai rumus
    private function amankan($nilai)
    {
        if (is_string($nilai) && strlen($nilai) > 1 && preg_match('/^[=+\-@]/', $nilai) === 1) {
            return "'".$nilai;
        }

        return $nilai;
    }
}
