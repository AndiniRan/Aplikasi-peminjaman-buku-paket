<?php

namespace App\Imports;

use App\Models\Buku;
use App\Models\Kategori;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BukuImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public int $berhasil = 0;
    public int $dilewati = 0;

    public function headingRow(): int
    {
        return 1;
    }

    private function ambil($row, array $keys): string
    {
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;

            if ($value !== null && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    private function adaHeader(Collection $rows, array $aliases): bool
    {
        $first = $rows->first();

        if (!$first) {
            return false;
        }

        foreach ($aliases as $alias) {
            if (array_key_exists($alias, $first->toArray())) {
                return true;
            }
        }

        return false;
    }

    public function collection(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            throw ValidationException::withMessages([
                'file_excel' => 'File Excel tidak memiliki data buku.'
            ]);
        }

        $headers = [
            'kategori' => ['kategori', 'nama_kategori', 'category'],
            'judul' => ['judul', 'judul_buku', 'nama_buku', 'title'],
            'penerbit' => ['penerbit', 'nama_penerbit', 'publisher'],
            'pengarang' => ['pengarang', 'penulis', 'author'],
            'tahun_terbit' => ['tahun_terbit', 'tahun', 'tahun_publikasi'],
            'total_stok' => ['total_stok', 'stok', 'jumlah_stok', 'jumlah_buku'],
        ];

        foreach ($headers as $nama => $aliases) {
            if (!$this->adaHeader($rows, $aliases)) {
                throw ValidationException::withMessages([
                    'file_excel' =>
                        'Kolom "' . $nama .
                        '" tidak ditemukan. Periksa baris pertama Excel.'
                ]);
            }
        }

        $kategoriList = Kategori::all();

        foreach ($rows as $index => $row) {
            $baris = $index + 2;

            $data = [
                'kategori' => $this->ambil(
                    $row,
                    $headers['kategori']
                ),
                'judul' => $this->ambil(
                    $row,
                    $headers['judul']
                ),
                'penerbit' => $this->ambil(
                    $row,
                    $headers['penerbit']
                ),
                'pengarang' => $this->ambil(
                    $row,
                    $headers['pengarang']
                ),
                'tahun_terbit' => $this->ambil(
                    $row,
                    $headers['tahun_terbit']
                ),
                'total_stok' => $this->ambil(
                    $row,
                    $headers['total_stok']
                ),
            ];

            if (
                count(array_filter(
                    $data,
                    fn ($value) => $value !== ''
                )) === 0
            ) {
                continue;
            }

            $validator = Validator::make(
                $data,
                [
                    'kategori' => 'required|string|max:255',
                    'judul' => 'required|string|max:255',
                    'penerbit' => 'required|string|max:150',
                    'pengarang' => 'required|string|max:150',
                    'tahun_terbit' =>
                        'required|integer|min:1900|max:' .
                        (date('Y') + 1),
                    'total_stok' =>
                        'required|integer|min:0|max:100000',
                ]
            );

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    'file_excel' =>
                        'Baris ' . $baris . ': ' .
                        $validator->errors()->first()
                ]);
            }

            $kategori = $kategoriList->first(function ($item) use ($data) {
                return mb_strtolower(
                    trim((string) $item->nama_kategori)
                ) === mb_strtolower($data['kategori']);
            });

            if (!$kategori && ctype_digit($data['kategori'])) {
                $kategori = $kategoriList->first(
                    fn ($item) =>
                        (string) $item->id === $data['kategori']
                );
            }

            if (!$kategori) {
                throw ValidationException::withMessages([
                    'file_excel' =>
                        'Baris ' . $baris .
                        ': kategori "' . $data['kategori'] .
                        '" tidak ditemukan. Tambahkan kategorinya terlebih dahulu.'
                ]);
            }

            $duplikat = Buku::where(
                'judul',
                $data['judul']
            )
                ->where('pengarang', $data['pengarang'])
                ->where('penerbit', $data['penerbit'])
                ->where('tahun_terbit', $data['tahun_terbit'])
                ->exists();

            if ($duplikat) {
                $this->dilewati++;
                continue;
            }

            Buku::create([
                'kategori_id' => $kategori->id,
                'judul' => $data['judul'],
                'penerbit' => $data['penerbit'],
                'pengarang' => $data['pengarang'],
                'tahun_terbit' => (int) $data['tahun_terbit'],
                'total_stok' => (int) $data['total_stok'],
                'stok_tersedia' => (int) $data['total_stok'],
                'sampul' => null,
            ]);

            $this->berhasil++;
        }

        if ($this->berhasil === 0 && $this->dilewati === 0) {
            throw ValidationException::withMessages([
                'file_excel' =>
                    'Tidak ada baris buku yang dapat diimport.'
            ]);
        }
    }
}
